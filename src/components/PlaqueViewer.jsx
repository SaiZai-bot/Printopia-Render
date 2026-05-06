import React, { useEffect, useRef, useState } from 'react'
import * as THREE from 'three'
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js'
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'

export default function PlaqueViewer({ canvases, partColors, selectedPart, onPartSelect }) {
  const mountRef = useRef(null)
  const cameraRef = useRef(null)
  const rendererRef = useRef(null)
  const plaqueRef = useRef(null)
  const designTexturesRef = useRef({ front: null, back: null })
  const partMaterialsRef = useRef({ front: new Set(), back: new Set(), body: new Set() })
  const [loaded, setLoaded] = useState(false)

  const forEachMaterial = (materialOrArray, callback) => {
    if (!materialOrArray) return
    if (Array.isArray(materialOrArray)) {
      materialOrArray.forEach((material) => {
        if (material) callback(material)
      })
      return
    }
    callback(materialOrArray)
  }

  const createTextureFromCanvas = (canvas) => {
    const canvasElement = canvas?.lowerCanvasEl || canvas?.getElement?.()
    if (!canvasElement) return null
    const tex = new THREE.CanvasTexture(canvasElement)
    tex.colorSpace = THREE.SRGBColorSpace
    tex.generateMipmaps = true
    tex.minFilter = THREE.LinearMipmapLinearFilter
    tex.magFilter = THREE.LinearFilter
    tex.needsUpdate = true
    return tex
  }

  const configureTexture = (texture) => {
    texture.flipY = false
    texture.wrapS = THREE.RepeatWrapping
    texture.wrapT = THREE.RepeatWrapping
    texture.offset.set(0, 0)
    texture.repeat.set(1, 1)
    texture.needsUpdate = true
  }

  const resetMaterials = () => {
    partMaterialsRef.current = { front: new Set(), back: new Set(), body: new Set() }
  }

  const register = (part, material) => {
    if (!material || !partMaterialsRef.current[part]) return
    partMaterialsRef.current[part].add(material)
  }

  const resolvePart = (child, material) => {
    const name = (material?.name || '').toLowerCase()
    const meshName = (child?.name || '').toLowerCase()
    if (name === 'front-view' || meshName.includes('object_52_3')) return 'front'
    if (name === 'back-view' || meshName.includes('object_52_4')) return 'back'
    return 'body'
  }

  const applyTextures = () => {
    const { front, back, body } = partMaterialsRef.current

    forEachMaterial(body, (material) => {
      material.map = null
      material.color.set(partColors?.body || '#ffffff')
      material.side = THREE.DoubleSide
      material.needsUpdate = true
    })

    forEachMaterial(front, (material) => {
      material.map = designTexturesRef.current.front || null
      material.color.set(designTexturesRef.current.front ? '#ffffff' : (partColors?.front || '#ffffff'))
      material.side = THREE.DoubleSide
      material.needsUpdate = true
    })

    forEachMaterial(back, (material) => {
      material.map = designTexturesRef.current.back || null
      material.color.set(designTexturesRef.current.back ? '#ffffff' : (partColors?.back || '#ffffff'))
      material.side = THREE.DoubleSide
      material.needsUpdate = true
    })
  }

  useEffect(() => {
    if (!mountRef.current) return

    const scene = new THREE.Scene()
    scene.background = new THREE.Color(0xfafafa)

    const camera = new THREE.PerspectiveCamera(50, mountRef.current.clientWidth / mountRef.current.clientHeight, 0.1, 1000)
    camera.position.set(0, 0, 5)
    cameraRef.current = camera

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true })
    renderer.setSize(mountRef.current.clientWidth, mountRef.current.clientHeight)
    mountRef.current.appendChild(renderer.domElement)
    rendererRef.current = renderer

    const controls = new OrbitControls(camera, renderer.domElement)
    controls.enableDamping = true

    scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.0))
    scene.add(new THREE.DirectionalLight(0xffffff, 0.6))

    const loader = new GLTFLoader()
    const draco = new DRACOLoader()
    draco.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.6/')
    loader.setDRACOLoader(draco)

    const setup = (gltf) => {
      const plaque = gltf.scene
      plaque.scale.set(1.2, 1.2, 1.2)
      // Recenter plaque geometry so positioning and offsets affect the visible model.
      try {
        const box = new THREE.Box3().setFromObject(plaque)
        const center = box.getCenter(new THREE.Vector3())
        // move the plaque so its center is near the origin, then nudge forward
        plaque.position.sub(center)
        plaque.position.add(new THREE.Vector3(0, -0.2, 0.8))
      } catch (e) {
        // fallback simple offset if bounding box fails
        plaque.position.set(0, -0.2, 1.2)
      }
      scene.add(plaque)
      plaqueRef.current = plaque
      resetMaterials()

      // choose primary meshes by area (largest)
      const candidates = { front: [], back: [], body: [] }
      plaque.traverse((child) => {
        if (!child.isMesh) return
        const sourceMaterials = Array.isArray(child.material) ? child.material : [child.material]
        const mats = sourceMaterials.map((material) => material?.clone?.() || material).filter(Boolean)
        if (mats.length === 0) return
        child.material = Array.isArray(child.material) ? mats : mats[0]
        const part = resolvePart(child, mats[0])
        let area = 0
        try { if (child.geometry) { if (!child.geometry.boundingBox) child.geometry.computeBoundingBox(); const size = new THREE.Vector3(); child.geometry.boundingBox.getSize(size); area = Math.abs(size.x * size.y) } } catch(e){}
        if (candidates[part]) {
          candidates[part].push({ mesh: child, materials: mats, area })
        }
      })
      Object.keys(candidates).forEach((part) => {
        const list = candidates[part]
        if (!list || list.length === 0) return
        list.sort((a,b) => b.area - a.area)
        const primary = list[0]
        primary.materials.forEach((m) => register(part, m))
        primary.mesh.userData.partName = part
      })

      applyTextures()
      setLoaded(true)
    }

    const modelUrls = [
      '/dist/models/Plaque-D.glb',
      './dist/models/Plaque-D.glb',
      '/models/Plaque-D.glb',
      '/Plaque-D.glb',
      './models/Plaque-D.glb',
      './Plaque-D.glb',
      './public/models/Plaque-D.glb',
      'models/Plaque-D.glb',
      'Plaque-D.glb'
    ]

    const loadModelAt = (index) => {
      if (index >= modelUrls.length) {
        console.error('CRITICAL: Plaque model not found in any expected path.')
        return
      }

      loader.load(
        modelUrls[index],
        setup,
        undefined,
        () => loadModelAt(index + 1)
      )
    }

    loadModelAt(0)

    const animate = () => { requestAnimationFrame(animate); controls.update(); if (designTexturesRef.current.front) designTexturesRef.current.front.needsUpdate = true; if (designTexturesRef.current.back) designTexturesRef.current.back.needsUpdate = true; renderer.render(scene, camera) }
    animate()

    const onResize = () => { if (!mountRef.current) return; const w = mountRef.current.clientWidth; const h = mountRef.current.clientHeight; camera.aspect = w/h; camera.updateProjectionMatrix(); renderer.setSize(w,h) }
    window.addEventListener('resize', onResize)

    return () => { window.removeEventListener('resize', onResize); controls.dispose(); if (mountRef.current && renderer.domElement) mountRef.current.removeChild(renderer.domElement) }
  }, [])

  useEffect(() => { if (!canvases || !plaqueRef.current || !loaded) return
    const update = (part, canvas) => { if (!canvas) return; const tex = createTextureFromCanvas(canvas); if (!tex) return; configureTexture(tex); if (part === 'back') { tex.repeat.y = -1; tex.offset.y = 1 } if (part === 'front') { tex.repeat.x = -1; tex.offset.x = 1 } if (designTexturesRef.current[part]) designTexturesRef.current[part].dispose(); designTexturesRef.current[part] = tex; applyTextures() }
    if (canvases.front) update('front', canvases.front)
    if (canvases.back) update('back', canvases.back)

    const events = ['object:modified','object:added','object:removed','text:changed','after:render']
    const cleanups = []
    ['front','back'].forEach((part) => { const c = canvases[part]; if (!c) return; const handler = () => update(part, c); events.forEach(e => c.on(e, handler)); cleanups.push(()=>events.forEach(e=>c.off(e, handler))) })
    return () => cleanups.forEach(f=>f())
  }, [canvases, loaded])

  useEffect(() => { if (!rendererRef.current || !cameraRef.current || !plaqueRef.current) return
    const onClick = (ev) => {
      const rect = rendererRef.current.domElement.getBoundingClientRect()
      const x = ((ev.clientX - rect.left) / rect.width) * 2 - 1
      const y = -((ev.clientY - rect.top) / rect.height) * 2 + 1
      const r = new THREE.Raycaster(); r.setFromCamera({x,y}, cameraRef.current)
      const ints = r.intersectObjects(plaqueRef.current.children, true)
      if (ints.length > 0) { const hit = ints[0]; const part = hit.object.userData.partName || null; if (part && onPartSelect) onPartSelect(part) }
    }
    rendererRef.current.domElement.addEventListener('click', onClick)
    return () => rendererRef.current?.domElement.removeEventListener('click', onClick)
  }, [onPartSelect])

  return (
    <div className="plaque-viewer-container">
      <div ref={mountRef} style={{ width: '100%', height: '100%' }} />
      {selectedPart && <div style={{position:'absolute',right:8,top:8,background:'rgba(0,0,0,0.7)',color:'#fff',padding:'6px 10px',borderRadius:6}}>Selected: {selectedPart}</div>}
    </div>
  )
}
