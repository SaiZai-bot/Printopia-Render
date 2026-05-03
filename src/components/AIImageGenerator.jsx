import React, { useState } from 'react';
import { fabric } from 'fabric';
import { Image as ImageIcon, Loader2, Wand2, AlertCircle, Download, Upload } from 'lucide-react';
import toast from 'react-hot-toast';

export default function AIImageGenerator({ fabricCanvas, onImageGenerated }) {
  const [prompt, setPrompt] = useState('');
  const [generating, setGenerating] = useState(false);
  const [error, setError] = useState(null);
  const [generatedImage, setGeneratedImage] = useState(null);
  const [generatedAsset, setGeneratedAsset] = useState(null);
  const [uploadedImageId, setUploadedImageId] = useState(null);

  const generateImage = async () => {
    if (!prompt.trim()) {
      toast.error('Please enter a prompt');
      return;
    }

    setGenerating(true);
    setError(null);
    const loadingToast = toast.loading('Generating image...');

    try {
      const apiUrl = `${import.meta.env.BASE_URL || '/'}api/ai-image`;
      const response = await fetch(apiUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ prompt }),
      });

      if (!response.ok) {
        const errText = await response.text();
        let message = errText;

        try {
          const data = JSON.parse(errText);
          message = data.error || data.messages?.error || errText;
        } catch {
          message = errText;
        }

        throw new Error(message || `Failed to generate image (${response.status})`);
      }

      const contentType = response.headers.get('content-type') || '';
      let imageUrl;
      let dataUrl;
      let size = 0;
      let mimeType = 'image/png';

      if (contentType.includes('application/json')) {
        const data = await response.json();
        imageUrl = data.image || data.result?.image || data.data?.image;

        if (!imageUrl) {
          throw new Error('The server did not return an image');
        }

        if (isRemoteImageUrl(imageUrl)) {
          dataUrl = imageUrl;
          mimeType = urlToMimeType(imageUrl) || mimeType;
        } else {
          dataUrl = await imageSourceToDataUrl(imageUrl);
          size = estimateDataUrlSize(dataUrl);
          mimeType = dataUrlToMimeType(dataUrl) || mimeType;
        }
      } else {
        const blob = await response.blob();

        if (!blob.type.startsWith('image/')) {
          throw new Error('The server did not return an image');
        }

        imageUrl = URL.createObjectURL(blob);
        dataUrl = await blobToDataUrl(blob);
        size = blob.size;
        mimeType = blob.type;
      }

      await ensureImageLoads(imageUrl);
      setGeneratedImage(imageUrl);
      setGeneratedAsset({
        dataUrl,
        size,
        mimeType,
        prompt: prompt.trim()
      });
      setUploadedImageId(null);
      addImageToCanvas(imageUrl);
      toast.success('Image generated successfully!', { id: loadingToast });
    } catch (err) {
      console.error('Generation error:', err);
      setError(err.message);
      toast.error('Failed to generate image', { id: loadingToast });
    } finally {
      setGenerating(false);
    }
  };

  const blobToDataUrl = (blob) => new Promise((resolve, reject) => {
    const reader = new FileReader();

    reader.onload = () => resolve(reader.result);
    reader.onerror = () => reject(new Error('Failed to save generated image'));
    reader.readAsDataURL(blob);
  });

  const ensureImageLoads = (imageSource) => new Promise((resolve, reject) => {
    const image = new Image();

    image.onload = () => resolve();
    image.onerror = () => reject(new Error('The generated image could not be loaded'));
    image.src = imageSource;
  });

  const imageSourceToDataUrl = async (imageSource) => {
    if (typeof imageSource !== 'string' || imageSource.trim() === '') {
      throw new Error('The generated image was empty');
    }

    if (imageSource.startsWith('data:image/')) {
      const base64 = imageSource.split(',')[1] || '';

      if (!base64.trim()) {
        throw new Error('The generated image was empty');
      }

      return imageSource;
    }

    const imageResponse = await fetch(imageSource);
    const imageBlob = await imageResponse.blob();

    if (!imageBlob.type.startsWith('image/')) {
      throw new Error('The generated image could not be loaded');
    }

    return blobToDataUrl(imageBlob);
  };

  const isRemoteImageUrl = (imageSource) => /^https?:\/\//i.test(imageSource);

  const urlToMimeType = (imageUrl) => {
    const cleanUrl = imageUrl.split('?')[0].toLowerCase();

    if (cleanUrl.endsWith('.jpg') || cleanUrl.endsWith('.jpeg')) {
      return 'image/jpeg';
    }

    if (cleanUrl.endsWith('.webp')) {
      return 'image/webp';
    }

    if (cleanUrl.endsWith('.png')) {
      return 'image/png';
    }

    return null;
  };

  const dataUrlToMimeType = (dataUrl) => {
    const match = dataUrl.match(/^data:([^;,]+)/);
    return match?.[1] || null;
  };

  const estimateDataUrlSize = (dataUrl) => {
    const base64 = dataUrl.split(',')[1] || '';
    return Math.floor((base64.length * 3) / 4);
  };

  const handleAddToUploads = () => {
    if (!generatedAsset) {
      toast.error('Generate an image first');
      return;
    }

    if (uploadedImageId) {
      toast.success('Image is already in My Images');
      onImageGenerated?.();
      return;
    }

    const galleryImage = saveGeneratedImageToGallery(generatedAsset);
    setUploadedImageId(galleryImage.id);
    toast.success('AI image added to My Images!');
    onImageGenerated?.(galleryImage);
  };

  const saveGeneratedImageToGallery = ({ dataUrl, size, mimeType, prompt: sourcePrompt }) => {
    const savedImages = localStorage.getItem('uploadedImages');
    let images = [];

    if (savedImages) {
      try {
        const parsedImages = JSON.parse(savedImages);
        images = Array.isArray(parsedImages) ? parsedImages : [];
      } catch (parseError) {
        console.error('Failed to load saved images:', parseError);
      }
    }

    const galleryImage = {
      id: Date.now(),
      name: buildGeneratedImageName(sourcePrompt, mimeType),
      dataUrl,
      uploadedAt: new Date().toISOString(),
      size,
      source: 'ai-generated',
      prompt: sourcePrompt.trim()
    };

    localStorage.setItem('uploadedImages', JSON.stringify([galleryImage, ...images]));
    window.dispatchEvent(new CustomEvent('printopia:image-generated', { detail: galleryImage }));

    return galleryImage;
  };

  const buildGeneratedImageName = (sourcePrompt, mimeType) => {
    const extension = mimeType.includes('jpeg') || mimeType.includes('jpg') ? 'jpg' : 'png';
    const promptSlug = sourcePrompt
      .trim()
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '')
      .slice(0, 36);

    return `ai-${promptSlug || 'generated-design'}-${Date.now()}.${extension}`;
  };

  const addImageToCanvas = (imageUrl) => {
    if (!fabricCanvas) {
      return;
    }

    fabric.Image.fromURL(imageUrl, (img) => {
      const canvasWidth = fabricCanvas.width;
      const canvasHeight = fabricCanvas.height;
      const maxSize = Math.min(canvasWidth, canvasHeight) * 0.7;
      const scale = Math.min(maxSize / img.width, maxSize / img.height, 1);

      img.scale(scale);
      img.set({
        left: canvasWidth / 2,
        top: canvasHeight / 2,
        originX: 'center',
        originY: 'center',
        selectable: true,
        hasControls: true,
        hasBorders: true,
        name: 'AI generated image'
      });

      fabricCanvas.add(img);
      fabricCanvas.setActiveObject(img);
      fabricCanvas.renderAll();
    }, { crossOrigin: 'anonymous' });
  };

  return (
    <div className="bg-white rounded-xl shadow-lg border border-gray-200 p-6 w-full max-w-2xl mx-auto my-4">
      <div className="flex items-center gap-3 mb-6">
        <div className="bg-indigo-100 p-2 rounded-lg">
          <Wand2 className="w-6 h-6 text-indigo-600" />
        </div>
        <div>
          <h2 className="text-2xl font-bold text-gray-800">AI Image Generator</h2>
          <p className="text-sm text-gray-500">Create unique designs using Stable Diffusion</p>
        </div>
      </div>

      <div className="space-y-4">
        <div>
          <label htmlFor="prompt" className="block text-sm font-medium text-gray-700 mb-1">
            Description
          </label>
          <textarea
            id="prompt"
            rows={4}
            className="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors resize-none"
            placeholder="A cute orange cat wearing sunglasses, drinking a milkshake, pop art style..."
            value={prompt}
            onChange={(e) => setPrompt(e.target.value)}
            disabled={generating}
          />
        </div>

        {error && (
          <div className="bg-red-50 text-red-700 p-3 rounded-lg flex items-start gap-2 text-sm border border-red-200">
            <AlertCircle className="w-5 h-5 flex-shrink-0 mt-0.5" />
            <p>{error}</p>
          </div>
        )}

        <button
          onClick={generateImage}
          disabled={generating || !prompt.trim()}
          className="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-semibold py-3 px-6 rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed"
        >
          {generating ? (
            <>
              <Loader2 className="w-5 h-5 animate-spin" />
              Generating...
            </>
          ) : (
            <>
              <ImageIcon className="w-5 h-5" />
              Generate Design
            </>
          )}
        </button>

        {generatedImage && (
          <div className="mt-6 border-t pt-6">
            <h3 className="text-lg font-semibold text-gray-800 mb-3">Result</h3>
            <div className="relative rounded-lg overflow-hidden border border-gray-200 bg-gray-50">
              <img
                src={generatedImage}
                alt={prompt}
                className="w-full h-auto object-contain max-h-96"
              />
              <div className="absolute top-2 right-2 flex gap-2">
                <a
                  href={generatedImage}
                  download="generated-design.png"
                  className="bg-white/90 hover:bg-white text-gray-800 p-2 rounded-full shadow-sm transition-colors"
                  title="Download Image"
                >
                  <Download className="w-4 h-4" />
                </a>
              </div>
            </div>
            <button
              type="button"
              onClick={handleAddToUploads}
              disabled={!!uploadedImageId}
              className="mt-3 w-full flex items-center justify-center gap-2 bg-[#6d0e09] hover:bg-[#8b1612] text-white font-semibold py-3 px-4 rounded-lg transition-colors disabled:bg-gray-300 disabled:text-gray-600 disabled:cursor-not-allowed"
            >
              <Upload className="w-4 h-4" />
              {uploadedImageId ? 'Added to Uploads' : 'Add to Uploads'}
            </button>
          </div>
        )}
      </div>
    </div>
  );
}
