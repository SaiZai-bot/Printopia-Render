import React, { useState } from 'react';
import { fabric } from 'fabric';

export default function AIImageGenerator({ fabricCanvas, onGenerationComplete }) {
  const [prompt, setPrompt] = useState("");
  const [loading, setLoading] = useState(false);

  const loadGeneratedImage = (imageSource) => {
    return new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.onerror = () => reject(new Error('Failed to load generated image'));
      image.src = imageSource;
    });
  };

  const handleGenerate = async () => {
    // 1. Safety check for prompt and canvas reference
    if (!prompt || !fabricCanvas) {
      console.error("AI Generator: Canvas reference or prompt missing");
      alert("Please ensure a mug part is selected and prompt is entered.");
      return;
    }
    console.debug('AI Generator: starting generation', { prompt, fabricCanvas });
    
    setLoading(true);

    try {
      const response = await fetch(import.meta.env.VITE_IMAGE_API_URL, {
        method: "POST",
        headers: { 
          "Content-Type": "application/json",
          "Authorization": `Bearer ${import.meta.env.VITE_IMAGE_API_KEY}` 
        },
        body: JSON.stringify({ prompt }),
      });

      if (!response.ok) {
        throw new Error(`API error: ${response.status}`);
      }

      const data = await response.json();

      if (data.image) {
        const imageElement = await loadGeneratedImage(data.image);

        // Try to construct a Fabric image from the native Image element, fallback to fromURL
        let fabricImg;
        try {
          fabricImg = new fabric.Image(imageElement);
        } catch (err) {
          console.warn('AI Generator: fabric.Image(image) failed, trying fromURL fallback', err);
          fabricImg = await new Promise((resolve, reject) => {
            fabric.Image.fromURL(data.image, (img) => img ? resolve(img) : reject(new Error('fromURL failed')));
          });
        }

        const canvasWidth = fabricCanvas.getWidth?.() || fabricCanvas.width || 300;
        const canvasHeight = fabricCanvas.getHeight?.() || fabricCanvas.height || 300;

        const imgWidth = fabricImg.width || imageElement.naturalWidth || imageElement.width || 1;
        const imgHeight = fabricImg.height || imageElement.naturalHeight || imageElement.height || 1;

        const maxWidth = canvasWidth * 0.6;
        const maxHeight = canvasHeight * 0.6;
        const scale = Math.min(maxWidth / imgWidth, maxHeight / imgHeight);

        fabricImg.set({
          scaleX: scale,
          scaleY: scale,
          left: canvasWidth / 2,
          top: canvasHeight / 2,
          originX: 'center',
          originY: 'center',
          selectable: true,
          hasControls: true,
          hasBorders: true,
          transparentCorners: false,
          cornerSize: 8
        });

        try {
          fabricCanvas.add(fabricImg);
          fabricCanvas.setActiveObject(fabricImg);
          fabricImg.bringToFront();
          fabricImg.setCoords?.();
          fabricCanvas.requestRenderAll?.() || fabricCanvas.renderAll?.();
        } catch (err) {
          console.error('AI Generator: adding image to canvas failed', err);
          throw err;
        }

        console.log('AI Generator: Image successfully placed on canvas');

        if (onGenerationComplete) {
          setTimeout(() => onGenerationComplete(), 300);
        }
      }
    } catch (err) {
      console.error("AI Generator Error:", err);
      alert("Failed to generate image. Please check your Cloudflare Worker logs.");
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="p-4 flex flex-col gap-4">
      <div className="flex flex-col gap-1">
        <h2 className="text-sm font-black uppercase tracking-wider text-gray-800">
          AI Image Generation
        </h2>
        <p className="text-[10px] text-gray-500 uppercase font-bold tracking-tight">
          Create magic for your mug
        </p>
      </div>

      <textarea 
        className="w-full border border-gray-200 p-3 rounded-xl text-sm focus:ring-2 focus:ring-[#8b1612] focus:border-transparent outline-none transition-all shadow-inner bg-white" 
        placeholder="A futuristic astronaut cat, oil painting style..."
        value={prompt}
        onChange={(e) => setPrompt(e.target.value)}
        rows={4}
      />

      <button 
        onClick={handleGenerate}
        disabled={loading || !prompt}
        className="w-full bg-[#6d0e09] text-white py-3.5 rounded-xl font-bold shadow-md 
                   hover:bg-[#8b1612] hover:shadow-lg active:scale-95 
                   transition-all duration-200 disabled:bg-gray-200 
                   disabled:text-gray-400 disabled:cursor-not-allowed flex justify-center items-center gap-2"
      >
        {loading ? "Generating..." : "Generate & Add"}
      </button>

      <p className="text-[9px] text-gray-400 text-center italic">
        The image will be added to the currently selected mug part.
      </p>
    </div>
  );
}