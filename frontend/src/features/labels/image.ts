const size = 96;
const logoWidth = 192;

/** Crops the picture to a small square. */
export async function profileImage(file: Blob): Promise<string> {
  const bitmap = await createImageBitmap(file);
  const edge = Math.min(bitmap.width, bitmap.height);
  return draw(bitmap, (bitmap.width - edge) / 2, (bitmap.height - edge) / 2, edge, edge, size, size);
}

/** Logos are often wide, so nothing is cut off. */
export async function logoImage(file: Blob): Promise<string> {
  const bitmap = await createImageBitmap(file);
  const {width, height} = bitmap;
  const scale = Math.min(1, logoWidth / width, size / height);
  return draw(bitmap, 0, 0, width, height, Math.max(1, Math.round(width * scale)), Math.max(1, Math.round(height * scale)));
}

/** A small new picture fits into a request and has no metadata. */
function draw(bitmap: ImageBitmap, x: number, y: number, fromWidth: number, fromHeight: number, width: number, height: number): string {
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const context = canvas.getContext('2d');
  if (!context) throw new Error('No canvas');
  // JPEG has no transparency.
  context.fillStyle = '#fff';
  context.fillRect(0, 0, width, height);
  context.imageSmoothingQuality = 'high';
  context.drawImage(bitmap, x, y, fromWidth, fromHeight, 0, 0, width, height);
  bitmap.close();
  return canvas.toDataURL('image/jpeg', .85);
}
