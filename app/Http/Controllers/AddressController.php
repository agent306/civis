<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function index(Request $request): Response
    {
        $addresses = Address::query()
            ->with('district')
            ->when($request->input('search'), function ($query, $search) {
                $query->whereRaw('name % ?', [$search])
                    ->orWhereRaw('name_dv % ?', [$search])
                    ->orWhereRaw('road % ?', [$search])
                    ->orderByRaw('similarity(name, ?) DESC', [$search]);
            })
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Addresses/Index', [
            'addresses' => $addresses,
            'filters' => $request->only('search'),
        ]);
    }

    public function show(Address $address): Response
    {
        $address->load('district');

        return Inertia::render('Addresses/Show', [
            'address' => $address,
        ]);
    }
}
