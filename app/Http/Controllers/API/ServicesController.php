<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServicesController extends Controller
{
    public function services(Request $request)
    {
        $data = iterator_to_array($this->serviceData($request->user()), false);

        return response()->json(['error' => false, 'data' => $data]);
    }

    public function serviceDetails(Request $request, string $slug)
    {
        foreach ($this->serviceData($request->user()) as $service) {
            if ($service['url'] === '/service/'.$slug) {
                return response()->json(['error' => false, 'data' => $service]);
            }
        }

        return response()->json(['error' => true, 'message' => 'Service not found.'], 404);
    }

    private function serviceData(User $user): \Generator
    {
        $services = $user->services()
            ->where('user_services.is_active', true)
            ->leftJoin('services', 'services.id', '=', 'user_services.service_id')
            ->orderBy('user_services.id')
            ->get(['user_services.title', 'user_services.content', 'user_services.image_path', 'services.name as catalog_name']);

        $used = [];
        foreach ($services as $service) {
            $title = $service->title ?: $service->catalog_name;
            if (blank($title)) {
                continue;
            }

            $base = Str::slug($title) ?: 'service';
            $slug = $base;
            for ($suffix = 2; isset($used[$slug]); $suffix++) {
                $slug = $base.'-'.$suffix;
            }
            $used[$slug] = true;

            yield [
                'title' => $title,
                'url' => '/service/'.$slug,
                'content' => $service->content,
                'image_path' => $service->image_path,
            ];
        }
    }
}
