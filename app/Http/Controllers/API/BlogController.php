<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function blogs(Request $request)
    {
        return response()->json([
            'error' => false,
            'data' => iterator_to_array($this->blogData($request->user()), false),
        ]);
    }

    public function blogDetails(Request $request, string $slug)
    {
        foreach ($this->blogData($request->user(), $slug) as $blog) {
            return response()->json(['error' => false, 'data' => $blog]);
        }

        return response()->json(['error' => true, 'message' => 'Blog not found.'], 404);
    }

    private function blogData(User $user, ?string $requestedSlug = null): \Generator
    {
        // Detail requests only need titles to resolve duplicate slugs.
        $columns = $requestedSlug === null ? ['title', 'content', 'image_path'] : ['id', 'title'];
        $blogs = $user->blogs()->where('is_active', true)->orderBy('id')->get($columns);
        $used = [];

        foreach ($blogs as $blog) {
            $base = Str::slug($blog->title) ?: 'blog';
            $slug = $base;
            for ($suffix = 2; isset($used[$slug]); $suffix++) {
                $slug = $base.'-'.$suffix;
            }
            $used[$slug] = true;

            if ($requestedSlug !== null) {
                if ($slug !== $requestedSlug) {
                    continue;
                }
                $blog = $user->blogs()->where('is_active', true)->find($blog->id, ['title', 'content', 'image_path']);
                if (!$blog) {
                    return;
                }
            }

            yield [
                'title' => $blog->title,
                'url' => '/blog/'.$slug,
                'content' => $blog->content,
                'image_path' => $blog->image_path,
            ];
        }
    }
}
