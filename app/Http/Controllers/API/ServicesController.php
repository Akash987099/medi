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
        $data = [];
        foreach ($this->serviceLinks($request->user()) as $link) {
            $data[] = $link;
        }

        return response()->json(['error' => false, 'data' => $data]);
    }

    public function serviceDetails(Request $request, string $slug)
    {
        $user = $request->user();
        foreach ($this->serviceLinks($user) as $id => $link) {
            if ($link['url'] !== '/service/'.$slug) {
                continue;
            }

            $service = $user->services()->where('is_active', true)->find($id, ['content', 'image_path']);
            if ($service) {
                return response()->json([
                    'error' => false,
                    'data' => $link + $service->only(['content', 'image_path']),
                ]);
            }
        }

        return response()->json(['error' => true, 'message' => 'Service not found.'], 404);
    }

    private function serviceLinks(User $user): \Generator
    {
        $services = $user->services()
            ->where('user_services.is_active', true)
            ->leftJoin('services', 'services.id', '=', 'user_services.service_id')
            ->orderBy('user_services.id')
            ->get(['user_services.id', 'user_services.title', 'services.name as catalog_name']);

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

            yield $service->id => ['title' => $title, 'url' => '/service/'.$slug];
        }
    }
}
