<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function stats(): JsonResponse
    {
        $total    = User::where('role', 'client')->count();
        $active   = User::where('role', 'client')->where('is_active', true)->count();
        $inactive = $total - $active;

        // Inscriptions par jour sur les 30 derniers jours
        $registrations = User::where('role', 'client')
            ->where('created_at', '>=', now()->subDays(29))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        // Générer tous les jours (0 si pas d'inscription)
        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $date       = now()->subDays($i)->format('Y-m-d');
            $days[$date] = $registrations[$date]->count ?? 0;
        }

        return response()->json([
            'total'         => $total,
            'active'        => $active,
            'inactive'      => $inactive,
            'registrations' => [
                'labels' => array_keys($days),
                'data'   => array_values($days),
            ],
        ]);
    }

    public function users(): JsonResponse
    {
        $users = User::where('role', 'client')
            ->select('id', 'name', 'email', 'is_active', 'created_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($users);
    }

    public function toggleUser(User $user): JsonResponse
    {
        if ($user->role === 'gestionnaire') {
            return response()->json(['message' => 'Action impossible sur un gestionnaire.'], 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return response()->json([
            'message'   => $user->is_active ? 'Compte activé.' : 'Compte désactivé.',
            'is_active' => $user->is_active,
        ]);
    }
}
