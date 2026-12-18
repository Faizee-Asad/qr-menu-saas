<?php
declare(strict_types=1);

/**
 * API Upload Controller
 * Handles authenticated tenant image uploads via AJAX (CSRF + OwnerMiddleware protected).
 */
final class UploadController extends Controller
{
    public function store(array $params = []): void
    {
        $restaurantId = Auth::restaurantId();
        if ($restaurantId === null) {
            $this->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
        }

        if (empty($_FILES['image'])) {
            $this->json(['ok' => false, 'error' => 'Please select an image file to upload.'], 422);
        }

        try {
            $path = ImageUploader::upload($_FILES['image'], $restaurantId);
            AuditLog::record('media.upload', Auth::id(), $restaurantId, ['path' => $path]);

            $this->json([
                'ok'   => true,
                'path' => $path,
                'url'  => url($path),
            ], 201);
        } catch (InvalidArgumentException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            app_log('error', 'Image upload failed', [
                'restaurant_id' => $restaurantId,
                'error'         => $e->getMessage(),
            ]);
            $this->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
