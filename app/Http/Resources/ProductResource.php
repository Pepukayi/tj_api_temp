<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        $data = parent::toArray($request);

        $data['stock'] = $this->stock;
        unset($data['on_hand']);
        $data['images'] = $this->formatImages($this->images ?? []);

        return $data;
    }

    /**
     * Format image paths by prepending the CloudFront URL.
     *
     * @param  array<int, string>  $images
     * @return array<int, string>
     */
    protected function formatImages(array $images): array
    {
        if (empty($images)) {
            return [];
        }

        $cloudfrontUrl = rtrim(env('AWS_CLOUDFRONT_URL', ''), '/');

        if ($cloudfrontUrl === '') {
            return $images;
        }

        return array_map(
            fn(string $image): string => $this->prefixCloudfrontUrl($cloudfrontUrl, $image),
            $images
        );
    }

    /**
     * Prepend CloudFront URL unless the path is already absolute.
     *
     * @param  string  $cloudfrontUrl
     * @param  string  $image
     * @return string
     */
    protected function prefixCloudfrontUrl(string $cloudfrontUrl, string $image): string
    {
        if (preg_match('#^https?://#i', $image)) {
            return $image;
        }

        return $cloudfrontUrl . '/' . ltrim($image, '/');
    }
}
