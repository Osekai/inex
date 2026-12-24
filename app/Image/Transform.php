<?php

namespace App\Image {
    class Transform
    {
        // pretty much all of this is pulled directly from anthera
        public static function ImageToPng($image, $compression = 6)
        {
            imagesavealpha($image, true);

            ob_start();
            imagepng($image, null, $compression);
            $imageData = ob_get_contents();
            ob_end_clean();

            return $imageData;
        }

        public static function GetResizeBounds($size, $direction, $sourceWidth, $sourceHeight)
        {
            // Calculate the new dimensions based on the specified direction
            if ($direction === "width") {
                $newWidth = $size;
                $newHeight = ($size / $sourceWidth) * $sourceHeight;
            } elseif ($direction === "height") {
                $newHeight = $size;
                $newWidth = ($size / $sourceHeight) * $sourceWidth;
            } else {
                return false; // Invalid direction
            }

            // Create a new image with transparency for the resized image
            if ($newWidth < 1) $newWidth = 1; // :/ dumb
            if ($newHeight < 1) $newHeight = 1;

            return [$newWidth, $newHeight];
        }

        public static function Resize($sourceImage, $size, $direction = "height")
        {
            $sourceWidth = imagesx($sourceImage);
            $sourceHeight = imagesy($sourceImage);

            // Create a new image with transparency
            $destinationImage = imagecreatetruecolor($sourceWidth, $sourceHeight);
            imagealphablending($destinationImage, false);
            imagesavealpha($destinationImage, true);

            // Copy the source image to the destination image
            imagecopy($destinationImage, $sourceImage, 0, 0, 0, 0, $sourceWidth, $sourceHeight);

            [$newWidth, $newHeight] = self::GetResizeBounds($size, $direction, $sourceWidth, $sourceHeight);

            $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resizedImage, false);
            imagesavealpha($resizedImage, true);

            // Resize the image
            imagecopyresampled($resizedImage, $destinationImage, 0, 0, 0, 0, $newWidth, $newHeight, $sourceWidth, $sourceHeight);

            // Destroy the temporary destination image
            imagedestroy($destinationImage);

            // Return the resized image with transparency
            return $resizedImage;
        }
    }
}
