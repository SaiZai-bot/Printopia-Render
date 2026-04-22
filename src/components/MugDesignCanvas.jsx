import React, { useEffect, useMemo, useRef, useState } from 'react';
import { fabric } from 'fabric';
import ImageGallery from './ImageGallery';

let fabricTextBaselinePatched = false;
let canvasTextBaselinePatched = false;

const patchCanvasTextBaseline = () => {
  if (canvasTextBaselinePatched || typeof window === 'undefined') {
    return;
  }

  const contextPrototype = window.CanvasRenderingContext2D?.prototype;
  const descriptor = contextPrototype && Object.getOwnPropertyDescriptor(contextPrototype, 'textBaseline');

  if (!descriptor?.set || !descriptor?.get) {
    return;
  }

  Object.defineProperty(contextPrototype, 'textBaseline', {
    configurable: true,
    enumerable: descriptor.enumerable,
    get: descriptor.get,
    set(value) {
      descriptor.set.call(this, value === 'alphabetical' ? 'alphabetic' : value);
    }
  });

  canvasTextBaselinePatched = true;
};

const patchFabricTextBaseline = () => {
  patchCanvasTextBaseline();

  if (fabricTextBaselinePatched || !fabric?.Text?.prototype?._setTextStyles) {
    return;
  }

  const originalSetTextStyles = fabric.Text.prototype._setTextStyles;

  fabric.Text.prototype._setTextStyles = function patchedSetTextStyles(ctx, ...args) {
    originalSetTextStyles.call(this, ctx, ...args);

    // Fabric v5 may set 'alphabetical', but browser Canvas API expects 'alphabetic'.
    if (ctx && ctx.textBaseline === 'alphabetical') {
      ctx.textBaseline = 'alphabetic';
    }
  };

  fabricTextBaselinePatched = true;
};

const PARTS = ['bottom', 'front', 'handle'];

const PART_CONFIG = {
  bottom: { label: 'Bottom', width: 230, height: 220, panelClass: 'rounded-full' },
  front: { label: 'Front', width: 320, height: 180, panelClass: 'rounded-2xl' },
  handle: { label: 'Handle', width: 120, height: 260, panelClass: 'rounded-2xl' }
};

const isTransparentDesignPart = (part) => part === 'front' || part === 'handle';

export default function MugDesignCanvas({
  setCanvasForPart,
  savedDesigns,
  saveDesignForPart,
  partColors,
  setPartColors,
  selectedPart,
  setSelectedPart
}) {
  patchFabricTextBaseline();

  const fabricCanvasesRef = useRef({ bottom: null, front: null, handle: null });
  const canvasNodeRefs = useRef({ bottom: null, front: null, handle: null });
  const fileInputRef = useRef(null);

  const [showBodyColor, setShowBodyColor] = useState(false);
  const [showColor, setShowColor] = useState(false);
  const [showShapePicker, setShowShapePicker] = useState(false);

  const activePart = PARTS.includes(selectedPart) ? selectedPart : 'front';
  const activeCanvas = fabricCanvasesRef.current[activePart];

  const applyPartClipPath = (part, fabricCanvas) => {
    if (part !== 'bottom') {
      fabricCanvas.clipPath = null;
      return;
    }

    const radius = Math.min(fabricCanvas.width, fabricCanvas.height) / 2;
    fabricCanvas.clipPath = new fabric.Circle({
      left: fabricCanvas.width / 2,
      top: fabricCanvas.height / 2,
      originX: 'center',
      originY: 'center',
      radius,
      absolutePositioned: true
    });
  };

  const addDefaultLabel = (fabricCanvas, part) => {
    const text = new fabric.IText(`${PART_CONFIG[part].label} Design`, {
      left: fabricCanvas.width / 2,
      top: fabricCanvas.height / 2,
      originX: 'center',
      originY: 'center',
      fontSize: 22,
      fill: '#222222',
      fontFamily: 'Arial'
    });
    fabricCanvas.add(text);
  };

  useEffect(() => {
    PARTS.forEach((part) => {
      const node = canvasNodeRefs.current[part];
      if (!node || fabricCanvasesRef.current[part]) {
        return;
      }

      const config = PART_CONFIG[part];
      const backgroundColor = isTransparentDesignPart(part)
        ? 'rgba(0,0,0,0)'
        : (partColors?.[part] || '#ffffff');
      const fabricCanvas = new fabric.Canvas(node, {
        width: config.width,
        height: config.height,
        backgroundColor,
        selection: true,
        enableRetinaScaling: true,
        preserveObjectStacking: true
      });

      applyPartClipPath(part, fabricCanvas);

      const savedDesign = savedDesigns?.[part];
      if (savedDesign) {
        fabricCanvas.loadFromJSON(savedDesign, () => {
          if (isTransparentDesignPart(part)) {
            fabricCanvas.setBackgroundColor('rgba(0,0,0,0)', fabricCanvas.renderAll.bind(fabricCanvas));
          }
          applyPartClipPath(part, fabricCanvas);
          fabricCanvas.renderAll();
        });
      } else {
        addDefaultLabel(fabricCanvas, part);
      }

      const persistPartDesign = () => {
        if (saveDesignForPart) {
          saveDesignForPart(part, fabricCanvas.toJSON());
        }
      };

      fabricCanvas.on('object:modified', persistPartDesign);
      fabricCanvas.on('object:added', persistPartDesign);
      fabricCanvas.on('object:removed', persistPartDesign);
      fabricCanvas.on('text:changed', persistPartDesign);

      fabricCanvasesRef.current[part] = fabricCanvas;
      if (setCanvasForPart) {
        setCanvasForPart(part, fabricCanvas);
      }
    });

    return () => {
      PARTS.forEach((part) => {
        const canvas = fabricCanvasesRef.current[part];
        if (!canvas) {
          return;
        }

        if (saveDesignForPart) {
          saveDesignForPart(part, canvas.toJSON());
        }

        canvas.dispose();
        fabricCanvasesRef.current[part] = null;
        if (setCanvasForPart) {
          setCanvasForPart(part, null);
        }
      });
    };
  }, []);

  useEffect(() => {
    PARTS.forEach((part) => {
      const canvas = fabricCanvasesRef.current[part];
      const nextColor = partColors?.[part];
      if (!canvas || isTransparentDesignPart(part) || !nextColor || canvas.backgroundColor === nextColor) {
        return;
      }

      canvas.setBackgroundColor(nextColor, canvas.renderAll.bind(canvas));
    });
  }, [partColors]);

  const handleAddShape = (shape) => {
    if (!activeCanvas) return;

    let object;
    if (shape === 'rectangle') {
      object = new fabric.Rect({ width: 90, height: 60, fill: '#efefef', left: 60, top: 60 });
    } else if (shape === 'circle') {
      object = new fabric.Circle({ radius: 35, fill: '#e0e0e0', left: 70, top: 70 });
    } else if (shape === 'triangle') {
      object = new fabric.Triangle({ width: 80, height: 70, fill: '#efefef', left: 70, top: 70 });
    } else if (shape === 'star') {
      const points = [];
      const outer = 35;
      const inner = 15;
      const n = 5;
      for (let i = 0; i < 2 * n; i += 1) {
        const r = i % 2 === 0 ? outer : inner;
        const a = (i * Math.PI) / n;
        points.push({ x: 50 + r * Math.sin(a), y: 50 - r * Math.cos(a) });
      }
      object = new fabric.Polygon(points, { fill: '#efefef', left: 90, top: 90 });
    } else if (shape === 'heart') {
      object = new fabric.Path(
        'M 50 30 C 50 10, 90 10, 90 30 C 90 50, 50 70, 50 90 C 50 70, 10 50, 10 30 C 10 10, 50 10, 50 30 Z',
        { fill: '#efefef', left: 60, top: 50, scaleX: 0.7, scaleY: 0.7 }
      );
    }

    if (object) {
      activeCanvas.add(object);
      activeCanvas.setActiveObject(object);
      activeCanvas.renderAll();
    }

    setShowShapePicker(false);
  };

  const addText = () => {
    if (!activeCanvas) return;

    const text = new fabric.IText('Tap to Edit', {
      left: activeCanvas.width / 2,
      top: activeCanvas.height / 2,
      originX: 'center',
      originY: 'center',
      fontSize: 24,
      fill: '#000000',
      fontFamily: 'Arial'
    });

    activeCanvas.add(text);
    activeCanvas.setActiveObject(text);
    text.enterEditing?.();
    text.selectAll?.();
    activeCanvas.renderAll();
  };

  const handleClear = () => {
    if (!activeCanvas) return;

    const fill = isTransparentDesignPart(activePart)
      ? 'rgba(0,0,0,0)'
      : (partColors?.[activePart] || '#ffffff');
    activeCanvas.clear();
    activeCanvas.setBackgroundColor(fill, activeCanvas.renderAll.bind(activeCanvas));
    applyPartClipPath(activePart, activeCanvas);
  };

  const handleSave = () => {
    if (!activeCanvas) return;

    const dataURL = activeCanvas.toDataURL({ format: 'png' });
    const link = document.createElement('a');
    link.href = dataURL;
    link.download = `${activePart}-design.png`;
    link.click();
  };

  const activePartColor = useMemo(() => {
    return partColors?.[activePart] || '#ffffff';
  }, [activePart, partColors]);

  return (
    <div className="flex flex-col w-full">
      <div className="mb-2 text-sm text-gray-600">
        Click a canvas area to target that mesh in 3D, then use tools to edit only that part.
      </div>

      <div className="flex flex-row w-full gap-4 items-start">
        <div className="flex flex-col items-center gap-2 py-2 pr-2">
          <div className="relative">
            <button
              className="px-2 h-10 rounded-lg flex items-center justify-center bg-white shadow border text-xs font-semibold"
              onClick={() => setShowBodyColor(!showBodyColor)}
            >
              Body Color
            </button>
            {showBodyColor && (
              <div className="absolute left-24 top-0 bg-white p-2 rounded shadow z-20">
                <input
                  type="color"
                  value={partColors?.body || '#ffffff'}
                  onChange={(e) => {
                    const nextColor = e.target.value;
                    if (setPartColors) {
                      setPartColors((prev) => ({ ...prev, body: nextColor }));
                    }
                  }}
                />
              </div>
            )}
          </div>

          <div className="relative">
            <button
              className="w-10 h-10 rounded-lg flex items-center justify-center bg-white shadow border"
              onClick={() => setShowColor(!showColor)}
            >
              🎨
            </button>
            {showColor && (
              <div className="absolute left-12 top-0 bg-white p-2 rounded shadow z-20">
                <input
                  type="color"
                  value={activePartColor}
                  onChange={(e) => {
                    const nextColor = e.target.value;
                    if (setPartColors) {
                      setPartColors((prev) => ({ ...prev, [activePart]: nextColor }));
                    }
                    if (activeCanvas) {
                      activeCanvas.setBackgroundColor(nextColor, activeCanvas.renderAll.bind(activeCanvas));
                    }
                  }}
                />
              </div>
            )}
          </div>

          <button className="w-10 h-10 rounded-lg bg-white shadow border" onClick={addText}>T</button>

          <div className="relative">
            <button
              className="w-10 h-10 rounded-lg bg-white shadow border"
              onClick={() => setShowShapePicker(!showShapePicker)}
            >
              ⬒
            </button>
            {showShapePicker && (
              <div className="absolute left-12 top-0 bg-white p-2 rounded shadow z-20 flex flex-col gap-1">
                {['rectangle', 'circle', 'triangle', 'star', 'heart'].map((shape) => (
                  <button
                    key={shape}
                    className="text-xs p-1 hover:bg-gray-100 uppercase"
                    onClick={() => handleAddShape(shape)}
                  >
                    {shape}
                  </button>
                ))}
              </div>
            )}
          </div>

          

          <button className="w-10 h-10 rounded-lg bg-white shadow border" onClick={handleClear}>🗑️</button>
          <button className="w-10 h-10 rounded-lg bg-white shadow border" onClick={handleSave}>💾</button>
        </div>

        <div className="flex-1 flex flex-col gap-5 items-center overflow-visible">
          {PARTS.map((part) => {
            const config = PART_CONFIG[part];
            const isActive = activePart === part;

            return (
              <div key={part} className="w-full flex flex-col items-center gap-2">
                <button
                  className={`text-xs font-semibold px-3 py-1 rounded-full border ${
                    isActive
                      ? 'bg-blue-600 text-white border-blue-600'
                      : 'bg-white text-gray-700 border-gray-200 hover:border-blue-400'
                  }`}
                  onClick={() => setSelectedPart?.(part)}
                >
                  {config.label}
                </button>

                <div
                  className={`border bg-gray-50 overflow-hidden transition-all ${config.panelClass} ${
                    isActive ? 'ring-2 ring-blue-500 border-blue-500' : 'border-gray-200'
                  }`}
                  style={{ width: config.width, height: config.height, maxWidth: '100%' }}
                  onClick={() => setSelectedPart?.(part)}
                >
                  <canvas
                    ref={(node) => {
                      canvasNodeRefs.current[part] = node;
                    }}
                  />
                </div>
              </div>
            );
          })}
        </div>
      </div>

      <div className="mt-4">
        <ImageGallery fabricCanvas={activeCanvas} />
      </div>
    </div>
  );
}