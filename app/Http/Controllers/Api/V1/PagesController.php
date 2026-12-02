<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Http\JsonResponse;

class PagesController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->success(PageResource::collection(Page::orderBy('id')->get()));
    }

    public function show(string $slug): JsonResponse
    {
        return $this->success(new PageResource(Page::where('slug', $slug)->firstOrFail()));
    }
}
