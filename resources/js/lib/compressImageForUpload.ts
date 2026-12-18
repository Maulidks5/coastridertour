const DEFAULT_TARGET_BYTES = 1_900_000;

/** Compress large admin uploads locally so they fit the hosting upload limit. */
export async function compressImageForUpload(file: File, targetBytes = DEFAULT_TARGET_BYTES): Promise<File> {
  if (file.size <= targetBytes) return file;

  if (!file.type.startsWith("image/")) {
    throw new Error("Choose a valid image file.");
  }

  const bitmap = await createImageBitmap(file);
  let scale = Math.min(1, 2200 / bitmap.width);

  try {
    for (let attempt = 0; attempt < 30; attempt += 1) {
      const width = Math.max(320, Math.round(bitmap.width * scale));
      const height = Math.max(1, Math.round(bitmap.height * (width / bitmap.width)));
      const canvas = document.createElement("canvas");
      canvas.width = width;
      canvas.height = height;

      const context = canvas.getContext("2d");
      if (!context) throw new Error("Image compression is unavailable in this browser.");
      context.drawImage(bitmap, 0, 0, width, height);

      for (const quality of [0.84, 0.78, 0.72, 0.66, 0.60, 0.54]) {
        const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, "image/webp", quality));
        if (blob && blob.size < targetBytes) {
          const baseName = file.name.replace(/\.[^.]+$/, "") || "image";
          return new File([blob], `${baseName}.webp`, { type: "image/webp", lastModified: file.lastModified });
        }
      }

      if (width <= 320) break;
      scale *= 0.82;
    }
  } finally {
    bitmap.close();
  }

  throw new Error("This image could not be compressed below the upload limit.");
}

export function showImageCompressionError(): void {
  window.alert("Picha haikuweza kubanwa. Jaribu JPG, PNG au WebP nyingine.");
}
