import React, { useMemo, useState } from 'react'
import MugViewer from '../components/MugViewer'
import MugDesignCanvas from '../components/MugDesignCanvas'
import PosterViewer from '../components/PosterViewer'
import PosterDesignCanvas from '../components/PosterDesignCanvas'
import PlaqueViewer from '../components/PlaqueViewer'
import PlaqueDesignCanvas from '../components/PlaqueDesignCanvas'
import ToteBagViewer from '../components/ToteBagViewer'
import ToteBagDesignCanvas from '../components/ToteBagDesignCanvas'

const PRODUCT_STUDIO_CONFIGS = {
  mug: {
    title: 'Custom Mug',
    subtitle: 'Ceramic mug with personalized graphics.',
    storageKey: 'mugDesignData',
    purchasePath: 'custom-mug/purchase-order-form',
    defaultSelectedPart: 'front',
    initialCanvases: { body: null, handle: null, front: null, bottom: null },
    initialPartColors: { body: '#ffffff', handle: '#ffffff', front: '#ffffff', bottom: '#ffffff' },
    initialSavedDesigns: { body: null, handle: null, front: null, bottom: null }
  },
  poster: {
    title: 'Custom Poster',
    subtitle: 'High-quality poster print with a single image area.',
    storageKey: 'posterDesignData',
    purchasePath: 'custom-poster/purchase-order-form',
    defaultSelectedPart: 'image',
    initialCanvases: { image: null },
    initialPartColors: { frame: '#ffffff', matting: '#ffffff', image: '#ffffff' },
    initialSavedDesigns: { image: null },
    canvasLabel: 'Image Area',
    canvasBackgroundLabel: 'IMAGE AREA BACKGROUND'
  },
  tshirt: {
    title: 'Custom T-Shirt',
    subtitle: 'Single print area for apparel artwork and text.',
    storageKey: 'tshirtDesignData',
    purchasePath: 'custom-tshirt/purchase-order-form',
    defaultSelectedPart: 'image',
    initialCanvases: { image: null },
    initialPartColors: { image: '#ffffff' },
    initialSavedDesigns: { image: null },
    canvasLabel: 'Print Area',
    canvasBackgroundLabel: 'PRINT AREA BACKGROUND'
  },
  plaque: {
    title: 'Custom Plaque',
    subtitle: 'One design area for award and recognition layouts.',
    storageKey: 'plaqueDesignData',
    purchasePath: 'custom-plaque/purchase-order-form',
    defaultSelectedPart: 'front',
    initialCanvases: { front: null, back: null },
    initialPartColors: { front: '#ffffff', back: '#ffffff' },
    initialSavedDesigns: { front: null, back: null },
    canvasLabel: 'Design Area',
    canvasBackgroundLabel: 'DESIGN AREA BACKGROUND'
  },
  totebag: {
    title: 'Custom Tote Bag',
    subtitle: 'Reusable bag with a bold centered design area.',
    storageKey: 'totebagDesignData',
    purchasePath: 'custom-totebag/purchase-order-form',
    defaultSelectedPart: 'front',
    initialCanvases: { body: null, front: null, back: null },
    initialPartColors: { body: '#ffffff', front: '#ffffff', back: '#ffffff' },
    initialSavedDesigns: { body: null, front: null, back: null }
  },
  pen: {
    title: 'Custom Pen',
    subtitle: 'Simple branding area for engraved or printed pens.',
    storageKey: 'penDesignData',
    purchasePath: 'custom-pen/purchase-order-form',
    defaultSelectedPart: 'image',
    initialCanvases: { image: null },
    initialPartColors: { image: '#ffffff' },
    initialSavedDesigns: { image: null },
    canvasLabel: 'Design Area',
    canvasBackgroundLabel: 'DESIGN AREA BACKGROUND'
  },
  trophy: {
    title: 'Custom Trophy',
    subtitle: 'Award artwork area for names, logos, and events.',
    storageKey: 'trophyDesignData',
    purchasePath: 'custom-trophy/purchase-order-form',
    defaultSelectedPart: 'image',
    initialCanvases: { image: null },
    initialPartColors: { image: '#ffffff' },
    initialSavedDesigns: { image: null },
    canvasLabel: 'Design Area',
    canvasBackgroundLabel: 'DESIGN AREA BACKGROUND'
  }
}

const PRODUCT_ALIASES = {
  'custom-mug': 'mug',
  mug: 'mug',
  'custom-poster': 'poster',
  poster: 'poster',
  posters: 'poster',
  'custom-tshirt': 'tshirt',
  'custom-tshirts': 'tshirt',
  tshirt: 'tshirt',
  tshirts: 'tshirt',
  'custom-plaque': 'plaque',
  'custom-plaques': 'plaque',
  plaque: 'plaque',
  plaques: 'plaque',
  'custom-totebag': 'totebag',
  'custom-totebags': 'totebag',
  totebag: 'totebag',
  totebags: 'totebag',
  'custom-pen': 'pen',
  pen: 'pen',
  'custom-trophy': 'trophy',
  trophy: 'trophy'
}

const normalizeProductKey = (value) => {
  const key = (value || '').toString().trim().toLowerCase()
  return PRODUCT_ALIASES[key] || key || 'mug'
}

const createGenericPreviewColors = (partColors) => {
  const color = partColors?.image || '#ffffff'
  return {
    border: color,
    accent: color
  }
}

function ProductMockPreview({ title, subtitle, partColors }) {
  const colors = createGenericPreviewColors(partColors)

  return (
    <div className="flex h-full min-h-[600px] items-center justify-center rounded-3xl bg-gradient-to-br from-white via-slate-50 to-slate-200 p-6">
      <div
        className="relative w-full max-w-[520px] overflow-hidden rounded-[2rem] border bg-white p-8 shadow-[0_24px_60px_rgba(17,24,39,0.12)]"
        style={{ borderColor: colors.border }}
      >
        <div className="absolute inset-x-0 top-0 h-2" style={{ backgroundColor: colors.accent }} />
        <div className="mb-4 text-sm font-semibold uppercase tracking-[0.24em] text-gray-500">Preview</div>
        <div className="mb-6 flex items-center justify-between gap-4">
          <div>
            <h3 className="text-3xl font-black text-gray-900">{title}</h3>
            <p className="mt-2 max-w-md text-sm leading-6 text-gray-600">{subtitle}</p>
          </div>
          <div className="rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 text-right">
            <div className="text-[11px] font-bold uppercase tracking-[0.18em] text-gray-500">Selected Color</div>
            <div className="mt-2 flex items-center gap-3">
              <span className="h-8 w-8 rounded-full border border-white shadow" style={{ backgroundColor: partColors?.image || '#ffffff' }} />
              <span className="font-mono text-xs text-gray-700">{partColors?.image || '#ffffff'}</span>
            </div>
          </div>
        </div>

        <div className="grid gap-4 rounded-[1.5rem] border border-dashed border-gray-300 bg-slate-50 p-5">
          <div className="rounded-[1.25rem] border border-gray-200 bg-white p-5 shadow-sm">
            <div className="mb-3 text-xs font-bold uppercase tracking-[0.22em] text-gray-500">Mock Product View</div>
            <div className="rounded-[1.2rem] border border-gray-200 bg-gradient-to-br from-white to-slate-100 p-5">
              <div className="flex h-56 items-center justify-center rounded-[1rem] border border-gray-200 bg-white text-center text-gray-500">
                {title}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}

export default function Studio({ productKey: incomingProductKey = 'mug' }) {
  const normalizedProductKey = useMemo(() => normalizeProductKey(incomingProductKey), [incomingProductKey])
  const productConfig = PRODUCT_STUDIO_CONFIGS[normalizedProductKey] || PRODUCT_STUDIO_CONFIGS.mug

  const [canvases, setCanvases] = useState(() => ({ ...productConfig.initialCanvases }))
  const [partColors, setPartColors] = useState(() => ({ ...productConfig.initialPartColors }))
  const [savedDesigns, setSavedDesigns] = useState(() => ({ ...productConfig.initialSavedDesigns }))
  const [selectedPart, setSelectedPart] = useState(productConfig.defaultSelectedPart)

  const goBack = () => {
    if (window.history.length > 1) {
      window.history.back()
      return
    }
    window.location.href = '/'
  }

  const handleOrderDesign = () => {
    localStorage.setItem(productConfig.storageKey, JSON.stringify({ savedDesigns, partColors, productKey: normalizedProductKey }))
    window.location.href = productConfig.purchasePath
  }

  const setCanvasForPart = (part, canvas) => {
    setCanvases((prev) => ({ ...prev, [part]: canvas }))
  }

  const saveDesignForPart = (part, designData) => {
    setSavedDesigns((prev) => ({ ...prev, [part]: designData }))
  }

  const handlePartSelect = (part) => {
    const editableParts = normalizedProductKey === 'mug'
      ? ['bottom', 'front', 'handle']
      : normalizedProductKey === 'totebag'
        ? ['front', 'back']
        : normalizedProductKey === 'plaque'
          ? ['front', 'back']
        : ['image']
    if (!editableParts.includes(part)) return
    setSelectedPart(part)
  }

  const renderEditor = () => {
    if (normalizedProductKey === 'mug') {
      return (
        <MugDesignCanvas
          setCanvasForPart={setCanvasForPart}
          savedDesigns={savedDesigns}
          saveDesignForPart={saveDesignForPart}
          partColors={partColors}
          setPartColors={setPartColors}
          selectedPart={selectedPart}
          setSelectedPart={setSelectedPart}
        />
      )
    }

    if (normalizedProductKey === 'totebag') {
      return (
        <ToteBagDesignCanvas
          setCanvasForPart={setCanvasForPart}
          savedDesigns={savedDesigns}
          saveDesignForPart={saveDesignForPart}
          partColors={partColors}
          setPartColors={setPartColors}
          selectedPart={selectedPart}
          setSelectedPart={setSelectedPart}
        />
      )
    }

    if (normalizedProductKey === 'plaque') {
      return (
        <PlaqueDesignCanvas
          setCanvasForPart={setCanvasForPart}
          savedDesigns={savedDesigns}
          saveDesignForPart={saveDesignForPart}
          partColors={partColors}
          setPartColors={setPartColors}
          selectedPart={selectedPart}
          setSelectedPart={setSelectedPart}
        />
      )
    }

    return (
      <PosterDesignCanvas
        setCanvasForPart={setCanvasForPart}
        savedDesigns={savedDesigns}
        saveDesignForPart={saveDesignForPart}
        partColors={partColors}
        setPartColors={setPartColors}
        selectedPart={selectedPart}
        setSelectedPart={setSelectedPart}
        canvasLabel={productConfig.canvasLabel || 'Image Area'}
        canvasBackgroundLabel={productConfig.canvasBackgroundLabel || 'IMAGE AREA BACKGROUND'}
        downloadPrefix={normalizedProductKey}
      />
    )
  }

  const renderPreview = () => {
    if (normalizedProductKey === 'mug') {
      return (
        <MugViewer
          mugColor={partColors.body}
          canvases={canvases}
          partColors={partColors}
          selectedPart={selectedPart}
          onPartSelect={handlePartSelect}
        />
      )
    }

    if (normalizedProductKey === 'poster') {
      return (
        <PosterViewer
          frameColor={partColors.frame}
          mattingColor={partColors.matting}
          canvases={canvases}
          partColors={partColors}
          selectedPart={selectedPart}
          onPartSelect={handlePartSelect}
        />
      )
    }

    if (normalizedProductKey === 'totebag') {
      return (
        <ToteBagViewer
          bagColor={partColors.body}
          canvases={canvases}
          partColors={partColors}
          selectedPart={selectedPart}
          onPartSelect={handlePartSelect}
        />
      )
    }

    if (normalizedProductKey === 'plaque') {
      return (
        <PlaqueViewer
          canvases={canvases}
          partColors={partColors}
          selectedPart={selectedPart}
          onPartSelect={handlePartSelect}
        />
      )
    }

    return <ProductMockPreview title={productConfig.title} subtitle={productConfig.subtitle} partColors={partColors} />
  }

  return (
    <div className="min-h-screen bg-gray-50 py-10">
      <div className="container mx-auto px-4">
        <div className="grid grid-cols-1 gap-8 items-start lg:grid-cols-[70%_1fr]">
          <div className="bg-white rounded-3xl shadow-lg p-8">
            <div className="flex items-start gap-4 mb-6">
              <button
                onClick={goBack}
                className="flex text-2xl text-gray-700 hover:text-primary-700 focus:outline-none"
                title="Go Back"
              >
                <span className="material-icons" style={{ fontSize: 24 }}>←</span>
              </button>

              <div>
                <h2 className="text-2xl font-semibold text-gray-900">Canvas Editor</h2>
                <p className="text-sm text-gray-500 italic">{productConfig.subtitle}</p>
              </div>
            </div>

            <div className="flex flex-col gap-6">
              <div className="rounded-3xl bg-gray-50 border border-gray-200 shadow-inner p-4">
                {renderEditor()}
              </div>
            </div>
          </div>

          <div className="flex flex-col gap-6">
            <div className="bg-white rounded-3xl shadow-lg p-8">
              <div className="flex justify-between items-center mb-5">
                <h2 className="text-2xl font-semibold text-gray-900">3D Preview</h2>
              </div>

              <div className="relative overflow-hidden rounded-3xl border border-gray-200 bg-[#f9f9f9]" style={{ minHeight: '600px' }}>
                {renderPreview()}
              </div>
            </div>

            <div className="flex justify-center mt-6">
              <button
                className="w-fit rounded-full bg-[#6d0e09] hover:bg-[#8b1612] px-10 py-2.5 text-white font-bold text-base shadow-md transition-all hover:scale-[1.02] active:scale-[0.98]"
                onClick={handleOrderDesign}
              >
                Order Design
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}