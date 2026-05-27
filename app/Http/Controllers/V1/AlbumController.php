<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlbumRequest;
use App\Http\Resources\V1\AlbumResource;
use App\Models\Album;
use Illuminate\Http\Request;

class AlbumController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/album",
     *     tags={"Albums"},
     *     summary="List all albums",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Paginated album list")
     * )
     */
    public function index(Request $request)
    {
        return AlbumResource::collection(Album::where('user_id', $request->user()->id)->paginate());
    }

    /**
     * @OA\Post(
     *     path="/api/v1/album",
     *     tags={"Albums"},
     *     summary="Create an album",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Vacation Photos")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Album created")
     * )
     */
    public function store(AlbumRequest $request)
    {
        $data = $request->all();
        $data['user_id'] = $request->user()->id;
        return new AlbumResource(Album::create($data));
    }

    /**
     * @OA\Get(
     *     path="/api/v1/album/{id}",
     *     tags={"Albums"},
     *     summary="Get a single album",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Album details"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function show(Request $request, Album $album)
    {
        if ($album->user_id != $request->user()->id) {
            return abort(403, 'Unauthorized action.');
        }
        return new AlbumResource($album);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/album/{id}",
     *     tags={"Albums"},
     *     summary="Update an album",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(@OA\Property(property="name", type="string", example="Updated Name"))
     *     ),
     *     @OA\Response(response=200, description="Album updated"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function update(AlbumRequest $request, Album $album)
    {
        if ($album->user_id != $request->user()->id) {
            return abort(403, 'Unauthorized action.');
        }
        $album->update($request->all());
        return new AlbumResource($album);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/album/{id}",
     *     tags={"Albums"},
     *     summary="Delete an album",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=204, description="Deleted"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function destroy(Request $request, Album $album)
    {
        if ($album->user_id != $request->user()->id) {
            return abort(403, 'Unauthorized action.');
        }
        $album->delete();
        return response('', 204);
    }
}
