<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Client;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    // ✅ OPTIMISATION 1: Cache avec expiration courte
    private const CACHE_DURATION = 300; // 5 minutes
    
    // ✅ OPTIMISATION 2: Statuts valides en constante
    private const VALID_STATUSES = ['livree', 'validee', 'en_preparation', 'expediee'];

    /**
     * Dashboard principal OPTIMISÉ
     */
    public function dashboard(): JsonResponse
    {
        try {
            $dateRange = request('date_range', '30days');
            $startDate = $this->getStartDate($dateRange);
            $endDate = now();
            
            // ✅ Cache avec clé unique par période
            $cacheKey = "dashboard_analytics_{$dateRange}_" . $startDate->format('Ymd');
            
            $analytics = Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($startDate, $endDate) {
                return [
                    'periode' => [
                        'date_debut' => $startDate->format('Y-m-d'),
                        'date_fin' => $endDate->format('Y-m-d'),
                        'periode_type' => request('date_range', '30days')
                    ],
                    'metriques_principales' => $this->getMainMetricsOptimized($startDate, $endDate),
                    'produits_performants' => $this->getTopProductsOptimized($startDate, $endDate),
                    'alertes_stock' => $this->getStockAlertsOptimized(),
                    'statistiques_stock_detaillees' => $this->getDetailedStockStatsOptimized()
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $analytics,
                'cached' => Cache::has($cacheKey)
            ]);

        } catch (\Exception $e) {
            Log::error('Dashboard Analytics Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des analytics',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    /**
     * Histogramme combiné OPTIMISÉ
     */
    public function combinedSalesHistogram(): JsonResponse
    {
        try {
            $dateRange = request('date_range', '30days');
            $startDate = $this->getStartDate($dateRange);
            $endDate = now();

            // ✅ Cache séparé pour l'histogramme
            $cacheKey = "histogram_{$dateRange}_" . $startDate->format('Ymd');
            
            $histogramData = Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($startDate, $endDate, $dateRange) {
                return [
                    'daily' => $this->getDailyHistogramOptimized($startDate, $endDate),
                    'monthly' => $this->getMonthlyHistogramOptimized($startDate, $endDate)
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $histogramData,
                'period' => $dateRange,
                'cached' => Cache::has($cacheKey)
            ]);

        } catch (\Exception $e) {
            Log::error('Histogram Error', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur histogramme',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // ========== MÉTHODES OPTIMISÉES ==========

    /**
     * ✅ Métriques principales - UNE SEULE REQUÊTE
     */
    private function getMainMetricsOptimized($startDate, $endDate): array
    {
        // ✅ OPTIMISATION: Tout en une seule requête avec JOIN
        $metrics = DB::table('commandes')
            ->leftJoin('commande_prods', 'commandes.idCommande', '=', 'commande_prods.idCommande')
            ->whereBetween('commandes.created_at', [$startDate, $endDate])
            ->whereIn('commandes.statut', self::VALID_STATUSES)
            ->select([
                DB::raw('SUM(commandes.total_commande) as total_revenue'),
                DB::raw('COUNT(DISTINCT commandes.idCommande) as total_orders'),
                DB::raw('COUNT(DISTINCT commandes.idClient) as active_clients'),
                DB::raw('SUM(commande_prods.quantite) as products_sold')
            ])
            ->first();

        return [
            'chiffre_affaires' => [
                'valeur' => round($metrics->total_revenue ?? 0, 2),
                'croissance' => 0,
                'tendance' => ($metrics->total_revenue ?? 0) > 0 ? 'positive' : 'stable'
            ],
            'commandes_total' => [
                'valeur' => $metrics->total_orders ?? 0,
                'croissance' => 0,
                'tendance' => ($metrics->total_orders ?? 0) > 0 ? 'positive' : 'stable'
            ],
            'clients_actifs' => [
                'valeur' => $metrics->active_clients ?? 0,
                'croissance' => 0,
                'tendance' => ($metrics->active_clients ?? 0) > 0 ? 'positive' : 'stable'
            ],
            'produits_vendus' => [
                'valeur' => $metrics->products_sold ?? 0,
                'croissance' => 0,
                'tendance' => ($metrics->products_sold ?? 0) > 0 ? 'positive' : 'stable'
            ]
        ];
    }

    /**
     * ✅ Top produits optimisé avec LIMIT
     */
    private function getTopProductsOptimized($startDate, $endDate): array
    {
        return DB::table('commande_prods')
            ->join('commandes', 'commande_prods.idCommande', '=', 'commandes.idCommande')
            ->join('produits', 'commande_prods.idProduit', '=', 'produits.idProduit')
            ->whereBetween('commandes.created_at', [$startDate, $endDate])
            ->whereIn('commandes.statut', self::VALID_STATUSES)
            ->select(
                'produits.nom_produit as produit',
                DB::raw('SUM(commande_prods.quantite) as quantite_vendue'),
                DB::raw('SUM(commande_prods.sous_total) as revenu_total')
            )
            ->groupBy('commande_prods.idProduit', 'produits.nom_produit')
            ->orderByDesc('revenu_total')
            ->limit(5) // ✅ LIMIT au niveau SQL
            ->get()
            ->map(fn($item) => [
                'produit' => $item->produit,
                'quantite_vendue' => $item->quantite_vendue,
                'revenu_total' => round($item->revenu_total, 2)
            ])
            ->toArray();
    }

    /**
     * ✅ Alertes stock optimisées - UNE SEULE REQUÊTE
     */
    private function getStockAlertsOptimized(): array
    {
        return Stock::with(['produit:idProduit,nom_produit']) // ✅ Sélection partielle
            ->whereIn('statut_automatique', ['Rupture', 'Faible'])
            ->orderByRaw("CASE WHEN statut_automatique = 'Rupture' THEN 0 ELSE 1 END")
            ->orderBy('quantite_reellement_disponible')
            ->limit(10) // ✅ LIMIT au niveau SQL
            ->get(['idStock', 'idProduit', 'quantite_reellement_disponible', 'statut_automatique', 'seuil_alerte'])
            ->map(fn($stock) => [
                'produit' => $stock->produit?->nom_produit ?? 'N/A',
                'quantite_restante' => $stock->quantite_reellement_disponible,
                'statut' => strtolower($stock->statut_automatique),
                'seuil_alerte' => $stock->seuil_alerte,
                'type' => $stock->statut_automatique === 'Rupture' ? 'rupture_stock' : 'stock_faible'
            ])
            ->toArray();
    }

    /**
     * ✅ Stats stock détaillées optimisées
     */
    private function getDetailedStockStatsOptimized(): array
    {
        // ✅ Requête agrégée efficace
        $stats = Stock::with(['produit:idProduit,nom_produit,prix_unitaire,prix_promotion'])
            ->whereIn('statut_automatique', ['Faible', 'Rupture'])
            ->get(['idStock', 'idProduit', 'quantite_reellement_disponible', 'statut_automatique', 'seuil_alerte']);

        $valeurFaible = 0;
        $valeurRupture = 0;
        $alertes = [];

        foreach ($stats as $stock) {
            if (!$stock->produit) continue;
            
            $prix = $stock->produit->prix_promotion ?? $stock->produit->prix_unitaire;
            $valeur = $stock->quantite_reellement_disponible * floatval($prix);

            if ($stock->statut_automatique === 'Faible') {
                $valeurFaible += $valeur;
            } else {
                $valeurRupture += $valeur;
            }

            $alertes[] = [
                'produit' => $stock->produit->nom_produit,
                'statut' => $stock->statut_automatique,
                'quantite' => $stock->quantite_reellement_disponible,
                'seuil_alerte' => $stock->seuil_alerte,
                'valeur' => round($valeur, 2),
                'urgence' => $stock->statut_automatique === 'Rupture' ? 'haute' : 'moyenne'
            ];
        }

        // ✅ Tri efficace
        usort($alertes, fn($a, $b) => 
            $a['urgence'] === $b['urgence'] 
                ? $a['quantite'] <=> $b['quantite']
                : ($a['urgence'] === 'haute' ? -1 : 1)
        );

        return [
            'valeur_stocks_faibles' => round($valeurFaible, 2),
            'valeur_stocks_rupture' => round($valeurRupture, 2),
            'produits_en_alerte' => array_slice($alertes, 0, 10),
            'total_produits_alerte' => count($alertes),
            'impact_financier_total' => round($valeurFaible + $valeurRupture, 2)
        ];
    }

    /**
     * ✅ Histogramme quotidien optimisé
     */
    private function getDailyHistogramOptimized($startDate, $endDate): array
    {
        // ✅ Requête groupée efficace
        $sales = DB::table('commandes')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('statut', self::VALID_STATUSES)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_commande) as chiffre_affaires'),
                DB::raw('COUNT(*) as commandes')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        // ✅ Génération optimisée des dates
        $period = CarbonPeriod::create($startDate, $endDate);
        $labels = [];
        $caData = [];
        $ordersData = [];

        foreach ($period as $date) {
            $dateKey = $date->format('Y-m-d');
            $sale = $sales->get($dateKey);
            
            $labels[] = $date->format('d/m');
            $caData[] = $sale ? round($sale->chiffre_affaires, 2) : 0;
            $ordersData[] = $sale ? $sale->commandes : 0;
        }

        return [
            'ventes_quotidiennes' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => "Chiffre d'Affaires (Ar)",
                    'data' => $caData,
                    'backgroundColor' => '#3B82F6',
                    'borderColor' => '#1D4ED8',
                    'borderWidth' => 1
                ]]
            ],
            'commandes_quotidiennes' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => 'Nombre de Commandes',
                    'data' => $ordersData,
                    'backgroundColor' => '#10B981',
                    'borderColor' => '#047857',
                    'borderWidth' => 1
                ]]
            ],
            'type' => 'daily',
            'period_days' => count($labels)
        ];
    }

    /**
     * ✅ Histogramme mensuel optimisé
     */
    private function getMonthlyHistogramOptimized($startDate, $endDate): array
    {
        $sales = DB::table('commandes')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('statut', self::VALID_STATUSES)
            ->select(
                DB::raw('YEAR(created_at) as annee'),
                DB::raw('MONTH(created_at) as mois'),
                DB::raw('SUM(total_commande) as chiffre_affaires'),
                DB::raw('COUNT(*) as commandes')
            )
            ->groupBy('annee', 'mois')
            ->orderBy('annee')
            ->orderBy('mois')
            ->get()
            ->keyBy(fn($s) => "{$s->annee}-" . str_pad($s->mois, 2, '0', STR_PAD_LEFT));

        $labels = [];
        $caData = [];
        $ordersData = [];
        
        $current = Carbon::parse($startDate)->startOfMonth();
        $end = Carbon::parse($endDate)->endOfMonth();

        while ($current <= $end) {
            $key = $current->format('Y-m');
            $sale = $sales->get($key);
            
            $labels[] = $this->getFrenchMonth($current->month) . ' ' . $current->year;
            $caData[] = $sale ? round($sale->chiffre_affaires, 2) : 0;
            $ordersData[] = $sale ? $sale->commandes : 0;
            
            $current->addMonth();
        }

        return [
            'ventes_mensuelles' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => "Chiffre d'Affaires (Ar)",
                    'data' => $caData,
                    'backgroundColor' => '#3B82F6',
                    'borderColor' => '#1D4ED8',
                    'borderWidth' => 1
                ]]
            ],
            'commandes_mensuelles' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => 'Nombre de Commandes',
                    'data' => $ordersData,
                    'backgroundColor' => '#10B981',
                    'borderColor' => '#047857',
                    'borderWidth' => 1
                ]]
            ],
            'type' => 'monthly',
            'period_months' => count($labels)
        ];
    }

    // ========== UTILITAIRES ==========

    private function getStartDate(string $dateRange): Carbon
    {
        return match($dateRange) {
            'today' => now()->startOfDay(),
            '7days' => now()->subDays(7)->startOfDay(),
            '30days' => now()->subDays(30)->startOfDay(),
            '90days' => now()->subDays(90)->startOfDay(),
            '6months' => now()->subMonths(6)->startOfMonth(),
            '1year' => now()->subYear()->startOfMonth(),
            '2years' => now()->subYears(2)->startOfMonth(),
            default => now()->subDays(30)->startOfDay()
        };
    }

    private function getFrenchMonth($month): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];
        return $months[$month] ?? "Mois $month";
    }
}