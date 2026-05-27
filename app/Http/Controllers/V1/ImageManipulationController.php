<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResizeImageRequest;
use App\Http\Resources\V1\ImageManipulationResource;
use App\Models\Album;
use App\Models\ImageManipulation;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class ImageManipulationController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/v1/image",
     *     tags={"Images"},
     *     summary="List all resized images",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Paginated image list")
     * )
     */
    public function index(Request $request)
    {
        return ImageManipulationResource::collection(ImageManipulation::where('user_id', $request->user()->id)->paginate());
    }
    /**
     * @OA\Get(
     *     path="/api/v1/image/by-album/{album}",
     *     tags={"Images"},
     *     summary="List images in an album",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="album", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Paginated image list"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function getByAlbum(Request $request, Album $album)
    {
        if ($album->user_id != $request->user()->id) {
            return abort(403, 'Unauthorized action.');
        }

        return ImageManipulationResource::collection(ImageManipulation::where([
            'user_id' => $request->user()->id,
            'album_id' => $album->id
        ])->paginate());
    }

    /**
     * @OA\Post(
     *     path="/api/v1/image/resize",
     *     tags={"Images"},
     *     summary="Resize an image (file upload or URL)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"image","w"},
     *                 @OA\Property(property="image", type="string", format="binary", description="Image file OR public URL"),
     *                 @OA\Property(property="w", type="string", example="200", description="Width in px or % (e.g. '200' or '50%')"),
     *                 @OA\Property(property="h", type="string", example="150", description="Height in px or % (optional)"),
     *                 @OA\Property(property="album_id", type="integer", description="Optional album ID")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Resized image info with output URL"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function resize(ResizeImageRequest $request)
    {
        $all = $request->all();

        /** @var UploadedFile|string $image */
        $image = $all['image'];
        unset($all['image']);
        $data = [
            'type' => ImageManipulation::TYPE_RESIZE,
            'data' => json_encode($all),
            'user_id' => $request->user()->id
        ];
        if (isset($all['album_id'])) {
            $album = Album::find($all['album_id']);
            if ($album->user_id != $request->user()->id){
                return abort(403, 'Unauthorized');
            }
            $data['album_id'] = $all['album_id'];
        }
        $dir = 'images/' . Str::random() . '/';
        $absolutePath = public_path($dir);
        if (!File::exists($absolutePath)) {
            File::makeDirectory($absolutePath, 0755, true);
        }
        if ($image instanceof UploadedFile) {
            $data['name'] = $image->getClientOriginalName();
            $filename = pathinfo($data['name'], PATHINFO_FILENAME);
            $extension = $image->getClientOriginalExtension();
            $originalPath = $absolutePath . $data['name'];
            $data['path'] = $dir . $data['name'];
            $image->move($absolutePath, $data['name']);

        } else {
            $data['name'] = pathinfo($image, PATHINFO_BASENAME);
            $filename = pathinfo($image, PATHINFO_FILENAME);
            $extension = pathinfo($image, PATHINFO_EXTENSION);
            $originalPath = $absolutePath . $data['name'];

            copy($image, $originalPath);
            $data['path'] = $dir . $data['name'];
        }

        $w = $all['w'];
        $h = $all['h'] ?? false;

        list($image, $width, $height) = $this->getWidthAndHeight($w, $h, $originalPath);

        $resizedFilename = $filename . '-resized.' . $extension;
        $image->resize($width, $height)->save($absolutePath . $resizedFilename);

        $data['output_path'] = $dir . $resizedFilename;

        $imageManipulation = ImageManipulation::create($data);

        return new ImageManipulationResource($imageManipulation);
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/image/{image}",
     *     tags={"Images"},
     *     summary="Delete an image record",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="image", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=204, description="Deleted"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function destroy(Request $request, ImageManipulation $image)
    {
        if ($image->user_id != $request->user()->id) {
            return abort(403, 'Unauthorized action.');
        }
        $image->delete();
        return response('', 204);
    }

    protected function getWidthAndHeight($w, $h, $originalPath)
    {
        $image = Image::make($originalPath);
        $originalWidth = $image->width();
        $originalHeight = $image->height();

        if (str_ends_with($w, '%')) {
            $ratioW = (float)(str_replace('%', '', $w));
            $ratioH = $h ? (float)(str_replace('%', '', $h)) : $ratioW;
            $newWidth = $originalWidth * $ratioW / 100;
            $newHeight = $originalHeight * $ratioH / 100;
        } else {
            $newWidth = (float)$w;

            /**
             * $originalWidth  -  $newWidth
             * $originalHeight -  $newHeight
             * -----------------------------
             * $newHeight =  $originalHeight * $newWidth/$originalWidth
             */
            $newHeight = $h ? (float)$h : ($originalHeight * $newWidth / $originalWidth);
        }

        return [$image, $newWidth, $newHeight];
    }
}
