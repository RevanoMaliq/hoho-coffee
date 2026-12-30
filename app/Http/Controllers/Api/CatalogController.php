<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreTable;
use App\Services\Catalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /** Dikirim dengan ETag, jadi penyegaran berkala biasanya hanya beberapa ratus bita. */
    public function show(Request $request, Catalog $catalog): JsonResponse
    {
        $response = response()->json($catalog->payload())->setPublic()->setMaxAge(0);
        $response->headers->addCacheControlDirective('must-revalidate');
        $response->setEtag(md5($response->getContent()));
        $response->headers->set('X-Waktu', now()->toIso8601String());
        $response->isNotModified($request);

        return $response;
    }

    /** Meja dari kode QR. */
    public function table(string $token): JsonResponse
    {
        $table = StoreTable::query()->with('store')->where('token', $token)->where('is_active', true)->first();
        abort_if(! $table || ! $table->store->is_active, 404, 'Kode meja ini tidak dikenal. Minta bantuan barista.');

        return response()->json(['token' => $table->token, 'name' => $table->name, 'store' => $table->store->slug]);
    }
}
