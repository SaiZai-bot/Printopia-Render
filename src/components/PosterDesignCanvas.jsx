import React, { useEffect, useMemo, useRef, useState } from 'react'
import { fabric } from 'fabric'
import ImageGallery from './ImageGallery'
import AIImageGenerator from './AIImageGenerator'

const patchCanvasTextBaseline = () => {
  const contextPrototype = window.CanvasRenderingContext2D?.prototype
  const descriptor = contextPrototype && Object.getOwnPropertyDescriptor(contextPrototype, 'textBaseline')

  if (!descriptor?.set || !descriptor?.get) {
    return
  }

  Object.defineProperty(contextPrototype, 'textBaseline', {
    configurable: true,
    enumerable: descriptor.enumerable,
    get: descriptor.get,
    set(value) {
      descriptor.set.call(this, value === 'alphabetical' ? 'alphabetic' : value)
    }
  })
}

const patchFabricTextBaseline = () => {
  patchCanvasTextBaseline()

  if (!fabric?.Text?.prototype?._setTextStyles) {
    return
  }

  const originalSetTextStyles = fabric.Text.prototype._setTextStyles

  fabric.Text.prototype._setTextStyles = function patchedSetTextStyles(ctx, ...args) {
    originalSetTextStyles.call(this, ctx, ...args)

    if (ctx && ctx.textBaseline === 'alphabetical') {
      ctx.textBaseline = 'alphabetic'
    }
  }
}

const PART_CONFIG = {
  image: { label: 'Image Area', width: 300, height: 400, panelClass: 'rounded-2xl' }
}

export default function PosterDesignCanvas({
  setCanvasForPart,
  savedDesigns,
  saveDesignForPart,
  partColors,
  setPartColors,
  selectedPart,
  setSelectedPart,
  canvasLabel = 'Image Area',
  canvasBackgroundLabel = 'IMAGE AREA BACKGROUND',
  downloadPrefix = 'poster'
}) {
  patchFabricTextBaseline()

  const fabricCanvasesRef = useRef({ image: null })
  const canvasNodeRefs = useRef({ image: null })
  const [activeTab, setActiveTab] = useState(null)

  const activePart = selectedPart === 'image' ? 'image' : 'image'
  const activeCanvas = fabricCanvasesRef.current[activePart]

  const addDefaultLabel = (fabricCanvas, part) => {
    const text = new fabric.IText(`${canvasLabel} Design`, {
      left: fabricCanvas.width / 2,
      top: fabricCanvas.height / 2,
      originX: 'center',
      originY: 'center',
      fontSize: 22,
      fill: '#222222',
      fontFamily: 'Arial'
    })
    fabricCanvas.add(text)
    fabricCanvas.centerObject(text)
    fabricCanvas.setActiveObject(text)
    fabricCanvas.renderAll()
  }

  useEffect(() => {
    const part = 'image'
    const node = canvasNodeRefs.current[part]
    if (!node || fabricCanvasesRef.current[part]) {
      return
    }

    const config = PART_CONFIG[part]
    const backgroundColor = partColors?.[part] || '#ffffff'
    const fabricCanvas = new fabric.Canvas(node, {
      width: config.width,
      height: config.height,
      backgroundColor,
      selection: true,
      enableRetinaScaling: true,
      preserveObjectStacking: true,
      centeredScaling: true,
      centeredRotation: true
    })

    const savedDesign = savedDesigns?.[part]
    if (savedDesign) {
      fabricCanvas.loadFromJSON(savedDesign, () => {
        fabricCanvas.renderAll()
      })
    } else {
      addDefaultLabel(fabricCanvas, part)
    }

    const persistPartDesign = () => {
      if (saveDesignForPart) {
        saveDesignForPart(part, fabricCanvas.toJSON())
      }
    }

    fabricCanvas.on('object:modified', persistPartDesign)
    fabricCanvas.on('object:added', persistPartDesign)
    fabricCanvas.on('object:removed', persistPartDesign)
    fabricCanvas.on('text:changed', persistPartDesign)

    fabricCanvasesRef.current[part] = fabricCanvas
    if (setCanvasForPart) {
      setCanvasForPart(part, fabricCanvas)
    }

    return () => {
      const canvas = fabricCanvasesRef.current[part]
      if (!canvas) {
        return
      }

      if (saveDesignForPart) {
        saveDesignForPart(part, canvas.toJSON())
      }

      canvas.dispose()
      fabricCanvasesRef.current[part] = null
      if (setCanvasForPart) {
        setCanvasForPart(part, null)
      }
    }
  }, [])

  useEffect(() => {
    const part = 'image'
    const canvas = fabricCanvasesRef.current[part]
    const nextColor = partColors?.[part]
    if (!canvas || !nextColor || canvas.backgroundColor === nextColor) {
      return
    }

    canvas.setBackgroundColor(nextColor, canvas.renderAll.bind(canvas))
  }, [partColors])

  const handleAddShape = (shape) => {
    if (!activeCanvas) return

    let object
    if (shape === 'rectangle') {
      object = new fabric.Rect({ width: 90, height: 60, fill: '#efefef', left: 60, top: 60 })
    } else if (shape === 'circle') {
      object = new fabric.Circle({ radius: 35, fill: '#e0e0e0', left: 70, top: 70 })
    } else if (shape === 'triangle') {
      object = new fabric.Triangle({ width: 80, height: 70, fill: '#efefef', left: 70, top: 70 })
    } else if (shape === 'star') {
      const points = []
      const outer = 35
      const inner = 15
      const n = 5
      for (let i = 0; i < 2 * n; i += 1) {
        const r = i % 2 === 0 ? outer : inner
        const a = (i * Math.PI) / n
        points.push({ x: 50 + r * Math.sin(a), y: 50 - r * Math.cos(a) })
      }
      object = new fabric.Polygon(points, { fill: '#efefef', left: 90, top: 90 })
    } else if (shape === 'heart') {
      object = new fabric.Path(
        'M 50 30 C 50 10, 90 10, 90 30 C 90 50, 50 70, 50 90 C 50 70, 10 50, 10 30 C 10 10, 50 10, 50 30 Z',
        { fill: '#efefef', left: 60, top: 50, scaleX: 0.7, scaleY: 0.7 }
      )
    }

    if (object) {
      activeCanvas.add(object)
      activeCanvas.centerObject(object)
      activeCanvas.setActiveObject(object)
      activeCanvas.renderAll()
    }
  }

  const addText = () => {
    if (!activeCanvas) return

    const text = new fabric.IText('Tap to Edit', {
      left: activeCanvas.width / 2,
      top: activeCanvas.height / 2,
      originX: 'center',
      originY: 'center',
      fontSize: 24,
      fill: '#000000',
      fontFamily: 'Arial'
    })

    activeCanvas.add(text)
    activeCanvas.centerObject(text)
    activeCanvas.setActiveObject(text)
    text.enterEditing?.()
    text.selectAll?.()
    activeCanvas.renderAll()
  }

  const handleClear = () => {
    if (!activeCanvas) return

    const fill = partColors?.image || '#ffffff'
    activeCanvas.clear()
    activeCanvas.setBackgroundColor(fill, activeCanvas.renderAll.bind(activeCanvas))
    addDefaultLabel(activeCanvas, 'image')
  }

  const handleSave = () => {
    if (!activeCanvas) return

    const dataURL = activeCanvas.toDataURL({ format: 'png' })
    const link = document.createElement('a')
    link.href = dataURL
    link.download = `${downloadPrefix}-design.png`
    link.click()
  }

  const activePartColor = useMemo(() => {
    return partColors?.image || '#ffffff'
  }, [partColors])

  const frameColor = partColors?.frame || '#ffffff'
  const mattingColor = partColors?.matting || '#ffffff'

  return (
    <div className="flex h-[600px] w-full overflow-hidden rounded-2xl bg-white">
      <div className="w-20 shrink-0 bg-[#6d0e09] py-6 text-white flex flex-col items-center gap-6">
        <SidebarButton
          icon="🎨"
          label="Colors"
          active={activeTab === 'color'}
          onClick={() => setActiveTab(activeTab === 'color' ? null : 'color')}
        />
        <SidebarButton
          icon="T"
          label="Text"
          active={false}
          onClick={() => addText()}
        />
        <SidebarButton
          icon="⬒"
          label="Shapes"
          active={activeTab === 'shape'}
          onClick={() => setActiveTab(activeTab === 'shape' ? null : 'shape')}
        />
        <SidebarButton
          icon="🖼️"
          label="Upload"
          active={activeTab === 'upload'}
          onClick={() => setActiveTab(activeTab === 'upload' ? null : 'upload')}
        />
        <SidebarButton
          icon="✨"
          label="AI Gen"
          active={activeTab === 'ai'}
          onClick={() => setActiveTab(activeTab === 'ai' ? null : 'ai')}
        />

        <div className="mt-auto flex flex-col gap-4">
          <button onClick={handleClear} className="text-xl opacity-70 hover:opacity-100" title="Clear">🗑️</button>
          <button onClick={handleSave} className="text-xl opacity-70 hover:opacity-100" title="Save">💾</button>
        </div>
      </div>

      {activeTab && (
        <div className="w-[410px] overflow-y-auto border-r border-gray-200 bg-gray-50 p-4">
          <div className="mb-6 flex items-center justify-between">
            <h3 className="text-xs font-bold tracking-wider uppercase text-gray-800">
              {activeTab === 'color' ? 'Canvas Background' : activeTab}
            </h3>
            <button onClick={() => setActiveTab(null)} className="text-gray-400 hover:text-gray-600">✕</button>
          </div>

          {activeTab === 'color' && (
            <div className="flex flex-col gap-6">
              <div>
                <label className="mb-2 block text-xs font-medium text-gray-500">FRAME COLOR</label>
                <div className="flex items-center gap-3">
                  <input
                    type="color"
                    className="h-12 w-12 cursor-pointer rounded"
                    value={frameColor}
                    onChange={(e) => {
                      const nextColor = e.target.value
                      setPartColors?.((prev) => ({ ...prev, frame: nextColor }))
                    }}
                  />
                  <span className="font-mono text-sm text-gray-600">{frameColor}</span>
                </div>
              </div>

              <div>
                <label className="mb-2 block text-xs font-medium text-gray-500">MATTING COLOR</label>
                <div className="flex items-center gap-3">
                  <input
                    type="color"
                    className="h-12 w-12 cursor-pointer rounded"
                    value={mattingColor}
                    onChange={(e) => {
                      const nextColor = e.target.value
                      setPartColors?.((prev) => ({ ...prev, matting: nextColor }))
                    }}
                  />
                  <span className="font-mono text-sm text-gray-600">{mattingColor}</span>
                </div>
              </div>

              <hr />

              <div>
                <label className="mb-2 block text-xs font-medium text-gray-500">{canvasBackgroundLabel}</label>
                <div className="flex items-center gap-3">
                  <input
                    type="color"
                    className="h-12 w-12 cursor-pointer rounded"
                    value={activePartColor}
                    onChange={(e) => {
                      const nextColor = e.target.value
                      setPartColors?.((prev) => ({ ...prev, image: nextColor }))
                      activeCanvas?.setBackgroundColor(nextColor, activeCanvas.renderAll.bind(activeCanvas))
                    }}
                  />
                  <span className="font-mono text-sm text-gray-600">{activePartColor}</span>
                </div>
              </div>
            </div>
          )}

          {activeTab === 'shape' && (
            <div className="grid grid-cols-2 gap-3">
              {['rectangle', 'circle', 'triangle', 'star', 'heart'].map((shape) => (
                <button
                  key={shape}
                  className="flex flex-col items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white p-3 transition-all hover:border-blue-500 hover:bg-blue-50"
                  onClick={() => handleAddShape(shape)}
                >
                  <div className="h-8 w-8 rounded-sm bg-gray-300" />
                  <span className="text-xs capitalize">{shape}</span>
                </button>
              ))}
            </div>
          )}

          {activeTab === 'upload' && (
            <ImageGallery fabricCanvas={activeCanvas} />
          )}

          {activeTab === 'ai' && (
            <AIImageGenerator
              fabricCanvas={activeCanvas}
              onImageGenerated={() => setActiveTab('upload')}
            />
          )}
        </div>
      )}

      <div className="flex flex-1 flex-col overflow-hidden bg-gray-50 p-6">
        <div className="mb-4 text-sm font-semibold text-gray-700">Image Area</div>
        <div className="flex flex-1 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white p-4">
          <div className="design-canvas-container flex items-center justify-center">
            <canvas ref={(node) => { canvasNodeRefs.current['image'] = node }} />
          </div>
        </div>
      </div>
    </div>
  )
}

function SidebarButton({ icon, label, active, onClick }) {
  return (
    <button
      onClick={onClick}
      className={`w-full flex flex-col items-center gap-1 py-2 transition-colors ${active ? 'border-r-4 border-yellow-300 bg-[#8b1612] text-yellow-300' : 'text-gray-200 hover:text-white'}`}
      title={label}
    >
      <span className="text-xl leading-none">{icon}</span>
      <span className="text-[10px] font-bold uppercase tracking-tighter leading-none">{label}</span>
    </button>
  )
}
