<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Game;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $games = Game::query()
            ->with(['category', 'platforms'])
            ->when($request->query('category'), fn ($query, $id) =>
                $query->where('category_id', $id))
            ->when($request->query('search'), fn ($query, $search) =>
                $query->where('title', 'like', "%{$search}%"))
            ->paginate(9)
            ->withQueryString();
        $featured = Game::where('featured', true)->first();
        $topRated = Game::with(['category', 'platforms'])
            ->orderByDesc('rating')
            ->limit(6)
            ->get();

        return view('home', [
            'games' => $games,
            'categories' => Category::withCount('games')->get(),
            'featured' => $featured,
            'topRated' => $topRated,
        ]);
    }

    public function show(int $id)
    {
        return view('game-detail', ['game' => Game::findOrFail($id)]);
    }

    public function wishlist()
    {
        return view('wishlist');
    }

    public function login()
    {
        return view('login');
    }
}
