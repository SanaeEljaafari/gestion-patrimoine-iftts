<?php

namespace App\Services;

use App\Models\Affectation;
use App\Models\Article;
use App\Models\Consommable;
use App\Models\Reaffectation;
use App\Models\Recuperation;
use App\Models\Salle;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AffectationService
{
    // ══════════════════════════════════════════════════════════════
    // VÉRIFIER LA CAPACITÉ D'UNE SALLE
    // ══════════════════════════════════════════════════════════════

    private function verifierCapaciteSalle(?int $salleId): void
    {
        
    }

    // ══════════════════════════════════════════════════════════════
    // AFFECTER UN ARTICLE NON CONSOMMABLE
    // ══════════════════════════════════════════════════════════════

    public function affecterArticle(array $data): Affectation
    {
        return DB::transaction(function () use ($data) {
            $article = Article::findOrFail($data['article_id']);

            if (!$article->estDisponible()) {
                throw new Exception(
                    "Cet article ne peut pas être affecté. " .
                    "Statut actuel : {$article->statut}."
                );
            }

            // Vérifier la capacité de la salle
            $this->verifierCapaciteSalle($data['salle_id'] ?? null);

            $affectation = Affectation::create([
                'type'             => 'article',
                'article_id'       => $article->id,
                'consommable_id'   => null,
                'bloc_id'          => $data['bloc_id'],
                'salle_id'         => $data['salle_id'] ?? null,
                'quantite'         => 1,
                'date_affectation' => $data['date_affectation'] ?? now()->toDateString(),
                'observations'     => $data['observations'] ?? null,
                'user_id'          => Auth::id(),
            ]);

            $article->update(['statut' => Article::AFFECTE]);

            return $affectation;
        });
    }

    // ══════════════════════════════════════════════════════════════
    // AFFECTER UN CONSOMMABLE
    // ══════════════════════════════════════════════════════════════

 // Dans AffectationService.php

public function affecterConsommable(array $data): Affectation
{
    // ── Étape 1 : Tout ce qui touche la base dans la transaction ──
    $affectation = DB::transaction(function () use ($data) {
        $consommable = Consommable::findOrFail($data['consommable_id']);

        if ($consommable->quantite_stock <= 0) {
            throw new Exception(
                "Stock épuisé — impossible d'affecter {$consommable->designation}."
            );
        }

        if ($data['quantite'] > $consommable->quantite_stock) {
            throw new Exception(
                "Stock insuffisant. Disponible : {$consommable->quantite_stock}, " .
                "demandé : {$data['quantite']}."
            );
        }

        $affectation = Affectation::create([
            'type'              => 'consommable',
            'article_id'        => null,
            'consommable_id'    => $consommable->id,
            'bloc_id'           => $data['bloc_id'],
            'salle_id'          => $data['salle_id'] ?? null,
            'quantite'          => $data['quantite'],
            'date_affectation'  => $data['date_affectation'] ?? now()->toDateString(),
            'date_recuperation' => now()->toDateString(),
            'observations'      => $data['observations'] ?? null,
            'user_id'           => Auth::id(),
        ]);

        $consommable->quantite_stock = $consommable->quantite_stock - $data['quantite'];
        $consommable->save();

        return $affectation;
    });

    // ── Étape 2 : Après le commit — recharger et vérifier les seuils ──
    // La transaction est commitée, on peut maintenant déclencher
    // la vérification qui va créer l'alerte si nécessaire
    $consommable = Consommable::find($data['consommable_id']);

    if ($consommable && !is_null($consommable->quantite_min)) {
        $stock    = (int) $consommable->quantite_stock;
        $seuilMin = (int) $consommable->quantite_min;
        $seuilFaible = (int) ceil($seuilMin * 1.3);

        if ($stock <= 0 || $stock <= $seuilMin || $stock <= $seuilFaible) {
            // Déclencher manuellement le même comportement que l'Observer
            app(\App\Observers\ConsommableObserver::class)
                ->updated($consommable);
        }
    }

    return $affectation;
}

    // ══════════════════════════════════════════════════════════════
    // RÉCUPÉRER UN ARTICLE
    // ══════════════════════════════════════════════════════════════

    public function recuperer(Affectation $affectation, array $data): Recuperation
    {
        return DB::transaction(function () use ($affectation, $data) {
            if ($affectation->estPourConsommable()) {
                throw new Exception(
                    "Un consommable affecté ne peut pas être récupéré."
                );
            }

            if (!$affectation->estActive()) {
                throw new Exception("Cette affectation a déjà été clôturée.");
            }

            $article = $affectation->article;

            $recuperation = Recuperation::create([
                'affectation_id'    => $affectation->id,
                'quantite'          => 1,
                'observations'      => $data['observations'] ?? null,
                'date_recuperation' => $data['date_recuperation'] ?? now()->toDateString(),
            ]);

            $affectation->update([
                'date_recuperation' => $data['date_recuperation'] ?? now()->toDateString(),
            ]);

            $article->update(['statut' => Article::DISPONIBLE]);

            return $recuperation;
        });
    }

    // ══════════════════════════════════════════════════════════════
    // RÉAFFECTER UN ARTICLE
    // ══════════════════════════════════════════════════════════════

   public function reaffecter(Affectation $affectation, array $data): Affectation
{
    return DB::transaction(function () use ($affectation, $data) {
        if ($affectation->estPourConsommable()) {
            throw new Exception("Un consommable ne peut pas être réaffecté.");
        }

        if (!$affectation->estActive()) {
            throw new Exception("Cette affectation est déjà terminée.");
        }

        // Bloquer la réaffectation dans la même salle
        if ($affectation->salle_id === ($data['salle_id'] ?? null)) {
            throw new Exception(
                "L'article est déjà affecté dans cette salle. Choisissez une autre salle."
            );
        }

        // Vérifier la capacité de la nouvelle salle
        $this->verifierCapaciteSalle($data['salle_id'] ?? null);

        Reaffectation::create([
            'affectation_id'     => $affectation->id,
            'salle_id'           => $data['salle_id'] ?? null,
            'quantite'           => 1,
            'observations'       => $data['observations'] ?? null,
            'date_reaffectation' => now()->toDateString(),
        ]);

        $affectation->update([
            'date_recuperation' => now()->toDateString(),
        ]);

        return Affectation::create([
            'type'             => 'article',
            'article_id'       => $affectation->article_id,
            'consommable_id'   => null,
            'bloc_id'          => $data['bloc_id'],
            'salle_id'         => $data['salle_id'] ?? null,
            'quantite'         => 1,
            'date_affectation' => now()->toDateString(),
            'observations'     => $data['observations'] ?? null,
            'user_id'          => Auth::id(),
        ]);
    });
}
    // ══════════════════════════════════════════════════════════════
    // RÉAPPROVISIONNER UN CONSOMMABLE
    // ══════════════════════════════════════════════════════════════

    public function reapprovisionner(
        Consommable $consommable,
        int $quantite,
        string $motif
    ): void {
        DB::transaction(function () use ($consommable, $quantite, $motif) {
            if ($quantite <= 0) {
                throw new Exception("La quantité doit être supérieure à zéro.");
            }

            $consommable->update([
                'quantite_stock' => $consommable->quantite_stock + $quantite,
                'observations'   => trim(
                    ($consommable->observations ?? '') .
                    "\n[RÉAPPROVISIONNEMENT +{$quantite}] {$motif}"
                ),
            ]);
        });
    }
}