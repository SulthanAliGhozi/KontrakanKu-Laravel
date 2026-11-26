<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\Maps\MapLocationService;

class HouseLocationController
{
    public function getLocation(Request $request): Response
    {
        $service = new MapLocationService();
        $lat = $request->get('lat') ? (float)$request->get('lat') : null;
        $lon = $request->get('lon') ? (float)$request->get('lon') : null;

        $data = $service->getHouseLocationDetails($lat, $lon);
        return Response::json($data);
    }
}
