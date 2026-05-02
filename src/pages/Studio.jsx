import React, { useState } from 'react';
import MugViewer from '../components/MugViewer';
import MugDesignCanvas from '../components/MugDesignCanvas';

const EDITABLE_PARTS = ['bottom', 'front', 'handle'];

export default function Studio() {
  // Handler for Order Design button
  const handleOrderDesign = () => {
    const designData = {
      savedDesigns,
      partColors
    };
    localStorage.setItem('mugDesignData', JSON.stringify(designData));
    window.location.href = 'custom-mug/purchase-order-form';
  };

  const goBack = () => {
    if (window.history.length > 1) {
      window.history.back();
      return;
    }
    window.location.href = '/';
  };

  // Mug customization states
  const [canvases, setCanvases] = useState({
    body: null,
    handle: null,
    front: null,
    bottom: null,
  });

  const [partColors, setPartColors] = useState({
    body: '#ffffff',
    handle: '#ffffff',
    front: '#ffffff',
    bottom: '#ffffff'
  });

  const [selectedPart, setSelectedPart] = useState('front');
  const [savedDesigns, setSavedDesigns] = useState({
    body: null,
    handle: null,
    front: null,
    bottom: null
  });

  const setCanvasForPart = (part, canvas) => {
    setCanvases(prev => ({ ...prev, [part]: canvas }));
  };

  const saveDesignForPart = (part, designData) => {
    setSavedDesigns(prev => ({ ...prev, [part]: designData }));
  };

  const handlePartSelect = (part) => {
    if (!EDITABLE_PARTS.includes(part)) return;
    setSelectedPart(part);
  };

  return (
    <div className="min-h-screen bg-gray-50 py-10">
      <div className="container mx-auto px-4">
        {/* Adjusted Grid: Two columns instead of three */}
        <div className="grid grid-cols-1 lg:grid-cols-[45%_1fr] gap-8 items-start">
          
          {/* LEFT COLUMN: Canvas Editor Card */}
          <div className="bg-white rounded-3xl shadow-lg p-8">
            <div className="flex items-start gap-4 mb-6">
              {/* Back button integrated inside the header */}
              <button
                onClick={goBack}
                className="flex text-2xl text-gray-700 hover:text-primary-700 focus:outline-none"
                title="Go Back"
              >
                <span className="material-icons" style={{ fontSize: 24 }}>←</span>
              </button>

              <div>
                <h2 className="text-2xl font-semibold text-gray-900">Canvas Editor</h2>
                <p className="text-sm text-gray-500 italic">Mug Customization</p>
              </div>
            </div>

            <div className="flex flex-col gap-6">
              <div className="rounded-3xl bg-gray-50 border border-gray-200 shadow-inner p-4">
                <MugDesignCanvas
                  setCanvasForPart={setCanvasForPart}
                  savedDesigns={savedDesigns}
                  saveDesignForPart={saveDesignForPart}
                  partColors={partColors}
                  setPartColors={setPartColors}
                  selectedPart={selectedPart}
                  setSelectedPart={setSelectedPart}
                />
              </div>
            </div>
          </div>

          {/* RIGHT COLUMN: 3D Preview Card */}
          <div className="flex flex-col gap-6">
            <div className="bg-white rounded-3xl shadow-lg p-8">
              <div className="flex justify-between items-center mb-5">
                <h2 className="text-2xl font-semibold text-gray-900">3D Preview</h2>
              </div>
              
              <div className="relative overflow-hidden rounded-3xl border border-gray-200 bg-[#f9f9f9]" style={{ minHeight: '520px' }}>
                <MugViewer
                  mugColor={partColors.body}
                  canvases={canvases}
                  partColors={partColors}
                  selectedPart={selectedPart}
                  onPartSelect={handlePartSelect}
                />
              </div>
            </div>

            <div className="flex justify-center mt-6"> 
              <button
                className="w-fit rounded-full bg-red-700 px-10 py-2.5 text-white font-bold text-base shadow-md transition-all hover:bg-red-600 hover:scale-[1.02] active:scale-[0.98]"
                onClick={handleOrderDesign}
              >
                Order Design
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}