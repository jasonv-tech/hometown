const MAX_IMAGES = 5;
const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;
const MAX_IMAGE_DIMENSION = 1920;
const VALID_IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

export { MAX_IMAGES };

function readFileAsDataUrl(file: File): Promise<string> {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => {
            resolve(reader.result as string);
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

function loadImageFromDataUrl(dataUrl: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => {
            resolve(image);
        };
        image.onerror = reject;
        image.src = dataUrl;
    });
}

function canvasToBlob(canvas: HTMLCanvasElement, mimeType: string, quality: number): Promise<Blob | null> {
    return new Promise((resolve) => {
        canvas.toBlob(
            (blob) => {
                resolve(blob);
            },
            mimeType,
            quality,
        );
    });
}

/** The photo redrawn at most MAX_IMAGE_DIMENSION a side as JPEG, lowering quality until it fits; null when it cannot be. */
async function shrunk(file: File): Promise<File | null> {
    const dataUrl = await readFileAsDataUrl(file);
    const image = await loadImageFromDataUrl(dataUrl);

    const maxSide = Math.max(image.width, image.height);
    const scale = maxSide > MAX_IMAGE_DIMENSION ? MAX_IMAGE_DIMENSION / maxSide : 1;
    const width = Math.max(1, Math.round(image.width * scale));
    const height = Math.max(1, Math.round(image.height * scale));

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    const ctx = canvas.getContext('2d');
    if (!ctx) return null;

    ctx.drawImage(image, 0, 0, width, height);

    let quality = 0.9;
    let blob = await canvasToBlob(canvas, 'image/jpeg', quality);
    while (blob && blob.size > MAX_UPLOAD_BYTES && quality > 0.5) {
        quality -= 0.1;
        blob = await canvasToBlob(canvas, 'image/jpeg', quality);
    }

    if (!blob) return null;

    const fileNameBase = file.name.replace(/\.[^/.]+$/, '') || `image_${String(Date.now())}`;
    return new File([blob], `${fileNameBase}.jpg`, {
        type: 'image/jpeg',
        lastModified: Date.now(),
    });
}

export async function normalizeImageForUpload(file: File): Promise<File | null> {
    if (!VALID_IMAGE_MIMES.includes(file.type)) {
        return null;
    }

    if (file.size <= MAX_UPLOAD_BYTES) {
        return file;
    }

    try {
        return (await shrunk(file)) ?? file;
    } catch {
        // A photo the browser cannot redraw goes as it is; the server says if it is too big.
        return file;
    }
}
