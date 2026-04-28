import React, { useState } from 'react'
import MugViewer from '../components/MugViewer'
import MugDesignCanvas from '../components/MugDesignCanvas'

const EDITABLE_PARTS = ['bottom', 'front', 'handle']

export default function Studio() {
  const goBack = () => {
    if (window.history.length > 1) {
      window.history.back()
      return
    }

    window.location.href = '/'
  }
  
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
  })
  const [selectedPart, setSelectedPart] = useState('front')
  const [savedDesigns, setSavedDesigns] = useState({
    body: null,
    handle: null,
    front: null,
    bottom: null
  })

  // Mug-specific functions
  const setCanvasForPart = (part, canvas) => {
    setCanvases(prev => ({ ...prev, [part]: canvas }));
  }

  const saveDesignForPart = (part, designData) => {
    setSavedDesigns(prev => ({ ...prev, [part]: designData }))
  }

  const handlePartSelect = (part) => {
    if (!EDITABLE_PARTS.includes(part)) {
      return
    }
    setSelectedPart(part)
  }

  return (
    <div className="min-h-screen bg-gray-50 py-10">
  <div className="container mx-auto px-4">
    <div className="grid grid-cols-1 lg:grid-cols-[5%_45%_50%] gap-2">

      <div className="flex justify-center pt-4">
        <button
        onClick={goBack}
        className="flex text-2xl text-gray-700 hover:text-primary-700 focus:outline-none"
        >
        <span className="material-icons" style={{ fontSize: 32 }}>←</span>
        </button>
      </div>

      <div className="bg-red rounded-3xl shadow-lg p-6">
        <div className="flex flex-col gap-4 mb-6">
          <div>
            <h2 className="text-2xl font-semibold text-gray-900">Canvas Editor</h2>
            <p className="text-sm text-gray-500">Mug</p>
          </div>
        </div>
        <div className="flex flex-col gap-6">
          <div className="rounded-3xl bg-white border border-gray-200 shadow-inner p-4">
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

      <div className="flex flex-col gap-6">
        <div className="bg-white rounded-3xl shadow-lg p-6">
          <h2 className="text-2xl font-semibold text-gray-900 mb-5">3D Preview</h2>
          <div className="relative overflow-hidden rounded-3xl border border-gray-200 bg-black" style={{ minHeight: '520px' }}>
            <MugViewer
              mugColor={partColors.body}
              canvases={canvases}
              partColors={partColors}
              selectedPart={selectedPart}
              onPartSelect={handlePartSelect}
            />
          </div>
        </div>
        <button
          className="w-full rounded-full bg-red-700 px-6 py-4 text-white font-semibold shadow-lg transition hover:bg-red-600"
          onClick={() => {
            // Gather 3D model info (canvases, partColors, etc.)
            const designInfo = {
              canvases,
              partColors,
              savedDesigns,
              selectedPart
            };
            sessionStorage.setItem('customDesign', JSON.stringify(designInfo));
            window.location.href = '/printopia/products/custom-mug/purchase-order-form';
          }}
        >
          Order Design
        </button>
      </div>
    </div>
  </div>
</div>
  )
}