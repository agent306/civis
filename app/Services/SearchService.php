<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SearchService
{
    public function search(string $query, int $limit = 20): array
    {
        $query = trim($query);

        if (empty($query)) {
            return ['voters' => [], 'addresses' => []];
        }

        $voters = DB::select("
            SELECT v.voter_id, v.name, v.mobile, v.gender, v.age, v.photo,
                   v.address_id,
                   addr.name AS address_name, addr.name_dv AS address_name_dv,
                   p.name AS party_name,
                   i.name AS island_name,
                   a.name AS atoll_name, a.code AS atoll_code,
                   vb.consit, vb.box_name,
                   similarity(v.name, ?) AS relevance
            FROM voters v
            LEFT JOIN parties p ON v.party_id = p.id
            LEFT JOIN islands i ON v.island_id = i.id
            LEFT JOIN atolls a ON i.atoll_id = a.id
            LEFT JOIN voter_boxes vb ON v.voter_box_id = vb.id
            LEFT JOIN addresses addr ON v.address_id = addr.id
            WHERE v.name % ? OR v.voter_id % ? OR v.mobile % ?
            ORDER BY similarity(v.name, ?) DESC
            LIMIT ?
        ", [$query, $query, $query, $query, $query, $limit]);

        $addresses = DB::select("
            SELECT addr.id, addr.name, addr.name_dv, addr.lat, addr.lng, addr.road, addr.road_dv, addr.postalcode,
                   d.name AS district, d.name_dv AS district_dv,
                   similarity(addr.name, ?) AS relevance
            FROM addresses addr
            LEFT JOIN districts d ON addr.district_id = d.id
            WHERE addr.name % ? OR addr.name_dv % ? OR addr.road % ?
            ORDER BY similarity(addr.name, ?) DESC
            LIMIT ?
        ", [$query, $query, $query, $query, $query, $limit]);

        return [
            'voters' => $voters,
            'addresses' => $addresses,
        ];
    }
}
