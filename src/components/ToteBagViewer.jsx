import React, { useEffect, useRef, useState } from 'react'
import * as THREE from 'three'
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js'
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'

export default function ToteBagViewer({ bagColor, canvases, partColors, selectedPart, onPartSelect }) {
  const mountRef = useRef(null)
  const sceneRef = useRef(null)
  const cameraRef = useRef(null)
  const rendererRef = useRef(null)
  const bagRef = useRef(null)
  const designTexturesRef = useRef({ front: null, back: null })
  const partMaterialsRef = useRef({
    body: new Set(),
    front: new Set(),
    back: new Set()
  })
  const [modelLoaded, setModelLoaded] = useState(false)

  const createTextureFromCanvas = (canvas) => {
    const canvasElement = canvas?.lowerCanvasEl || canvas?.getElement?.()
    if (!canvasElement) return null

    const texture = new THREE.CanvasTexture(canvasElement)
    texture.colorSpace = THREE.SRGBColorSpace
    // Enable mipmaps and higher-quality minification for clearer renders when
    // the canvas texture is scaled on the 3D model.
    texture.generateMipmaps = true
    texture.minFilter = THREE.LinearMipmapLinearFilter
    texture.magFilter = THREE.LinearFilter
    try {
      const maxAniso = rendererRef.current?.capabilities?.getMaxAnisotropy?.() || 1
      texture.anisotropy = maxAniso
    } catch (e) {
      // ignore if renderer not available yet
    }
    texture.needsUpdate = true
    return texture
  }

  const configureTexture = (texture) => {
    texture.needsUpdate = true
    // Canvas textures should not be flipped so they map correctly to exterior UVs
    texture.flipY = false
    // Use repeat wrapping so negative repeat values correctly mirror the texture
    texture.wrapS = THREE.RepeatWrapping
    texture.wrapT = THREE.RepeatWrapping
    texture.offset.set(0, 0)
    texture.repeat.set(1, 1)
  }

  const resetPartMaterials = () => {
    partMaterialsRef.current = {
      body: new Set(),
      front: new Set(),
      back: new Set()
    }
  }

  const registerPartMaterial = (partName, material) => {
    if (!material || !partMaterialsRef.current[partName]) return
    partMaterialsRef.current[partName].add(material)
  }

  const resolvePartNameFromMaterial = (child, material) => {
    const meshName = (child?.name || '').toLowerCase()
    const materialName = (material?.name || '').toLowerCase()

    if (materialName === 'front-view' || meshName === 'object_0_3') return 'front'
    if (materialName === 'back-view' || meshName === 'object_0_4') return 'back'
    return 'body'
  }

  const applyTexturesToCurrentBag = () => {
    const { body, front, back } = partMaterialsRef.current

    body.forEach((material) => {
      if (!material) return
      material.map = null
      material.transparent = false
      material.side = THREE.DoubleSide
      material.color.set(partColors?.body || bagColor || '#ffffff')
      material.opacity = 1
      material.needsUpdate = true
    })

      front.forEach((material) => {
      if (!material) return
      material.map = designTexturesRef.current.front || null
      material.color.set(designTexturesRef.current.front ? '#ffffff' : (partColors?.front || '#ffffff'))
      material.transparent = false
        // Render only the outward-facing side so the print appears on the outside of the tote
        material.side = THREE.BackSide
      material.opacity = 1
      material.needsUpdate = true
    })

    back.forEach((material) => {
      if (!material) return
      material.map = designTexturesRef.current.back || null
      material.color.set(designTexturesRef.current.back ? '#ffffff' : (partColors?.back || '#ffffff'))
      material.transparent = false
      // Render only the outward-facing side so the print appears on the outside of the tote
      material.side = THREE.BackSide
      material.opacity = 1
      material.needsUpdate = true
    })
  }

  useEffect(() => {
    if (!mountRef.current) return

    const scene = new THREE.Scene()
    scene.background = new THREE.Color(0xfafafa)
    sceneRef.current = scene

    const camera = new THREE.PerspectiveCamera(75, mountRef.current.clientWidth / mountRef.current.clientHeight, 0.1, 1000)
    camera.position.set(0, 0, 30)
    cameraRef.current = camera

    const renderer = new THREE.WebGLRenderer({ antialias: true })
    renderer.setSize(mountRef.current.clientWidth, mountRef.current.clientHeight)
    mountRef.current.appendChild(renderer.domElement)
    rendererRef.current = renderer

    const controls = new OrbitControls(camera, renderer.domElement)
    controls.enableDamping = true
    controls.dampingFactor = 0.05
    controls.enableZoom = true
    controls.enablePan = true
    controls.minDistance = 2
    controls.maxDistance = 10

    scene.add(new THREE.AmbientLight(0xffffff, 1.15))
    scene.add(new THREE.HemisphereLight(0xffffff, 0xe8e8e8, 1.05))

    const light1 = new THREE.DirectionalLight(0xffffff, 0.7)
    light1.position.set(5, 5, 5)
    scene.add(light1)

    const light2 = new THREE.DirectionalLight(0xffffff, 0.35)
    light2.position.set(-5, 3, -5)
    scene.add(light2)

    const loader = new GLTFLoader()
    const dracoLoader = new DRACOLoader()
    dracoLoader.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.6/')
    loader.setDRACOLoader(dracoLoader)

    const setupLoadedBag = (gltf) => {
      const bag = gltf.scene
      bag.scale.set(2.1, 2.1, 2.1)
      bag.position.set(0, -3.5, 0)
      bag.rotation.y = Math.PI
      scene.add(bag)
      bagRef.current = bag
      resetPartMaterials()

      // Collect mesh candidates for each part and choose the largest one to receive the texture.
      const partCandidates = { body: [], front: [], back: [] }

      bag.traverse((child) => {
        if (!child.isMesh) return

        const sourceMaterials = Array.isArray(child.material) ? child.material : [child.material]
        const clonedMaterials = sourceMaterials.map((material) => material?.clone?.() || material)
        child.material = Array.isArray(child.material) ? clonedMaterials : clonedMaterials[0]

        const partName = resolvePartNameFromMaterial(child, clonedMaterials[0])

        // Estimate mesh size to determine the primary surface for each part.
        let area = 0
        try {
          const geom = child.geometry
          if (geom) {
            if (!geom.boundingBox) geom.computeBoundingBox()
            const size = new THREE.Vector3()
            geom.boundingBox.getSize(size)
            area = Math.abs(size.x * size.y)
          }
        } catch (e) {
          area = 0
        }

        if (partName && partCandidates[partName]) {
          partCandidates[partName].push({ mesh: child, materials: clonedMaterials, area })
        } else {
          partCandidates.body.push({ mesh: child, materials: clonedMaterials, area })
        }
      })

      // For each part, pick the largest candidate mesh and register its materials only.
      Object.keys(partCandidates).forEach((part) => {
        const list = partCandidates[part]
        if (!list || list.length === 0) return
        list.sort((a, b) => b.area - a.area)
        const primary = list[0]
        primary.materials.forEach((material) => registerPartMaterial(part, material))
        // mark primary mesh with part name for raycasting selection
        primary.mesh.userData.partName = part
      })

      applyTexturesToCurrentBag()
      setModelLoaded(true)
    }

    const modelUrls = ['./models/Tote-Bag.glb', './Tote-Bag.glb', './public/models/Tote-Bag.glb', '/Tote-Bag.glb']

    const loadModelAt = (index) => {
      if (index >= modelUrls.length) {
        console.error('CRITICAL: Tote bag model not found in any expected path.')
        return
      }

      loader.load(
        modelUrls[index],
        setupLoadedBag,
        undefined,
        () => loadModelAt(index + 1)
      )
    }

    loadModelAt(0)

    const animate = () => {
      requestAnimationFrame(animate)
      controls.update()

      if (designTexturesRef.current.front) designTexturesRef.current.front.needsUpdate = true
      if (designTexturesRef.current.back) designTexturesRef.current.back.needsUpdate = true

      renderer.render(scene, camera)
    }

    animate()

    const handleResize = () => {
      if (!mountRef.current) return
      const width = mountRef.current.clientWidth
      const height = mountRef.current.clientHeight
      camera.aspect = width / height
      camera.updateProjectionMatrix()
      renderer.setSize(width, height)
    }

    window.addEventListener('resize', handleResize)

    return () => {
      window.removeEventListener('resize', handleResize)
      controls.dispose()
      if (mountRef.current && renderer.domElement) {
        mountRef.current.removeChild(renderer.domElement)
      }
    }
  }, [])

  useEffect(() => {
    if (bagRef.current && partColors && modelLoaded) {
      applyTexturesToCurrentBag()
    }
  }, [bagColor, partColors, modelLoaded])

  useEffect(() => {
    if (!canvases || !bagRef.current || !modelLoaded) return

    const updateTextureForPart = (partName, canvas) => {
      if (!canvas) return
      const texture = createTextureFromCanvas(canvas)
      if (!texture) return
      configureTexture(texture)

      // The front panel UVs are mirrored on this model, so flip horizontally
      // to make the design face outward instead of disappearing into the bag.
      if (partName === 'front') {
        texture.repeat.x = -1
        texture.offset.x = 1
      }

      // Some models map the back face with an inverted V coordinate.
      // Flip vertically for the back canvas so text/design appears upright on the exterior.
      if (partName === 'back') {
        texture.repeat.y = -1
        texture.offset.y = 1
      }

      if (designTexturesRef.current[partName]) {
        designTexturesRef.current[partName].dispose()
      }

      designTexturesRef.current[partName] = texture
      applyTexturesToCurrentBag()
    }

    if (canvases.front) updateTextureForPart('front', canvases.front)
    if (canvases.back) updateTextureForPart('back', canvases.back)

    const cleanupFunctions = []
    const events = ['object:modified', 'object:added', 'object:removed', 'object:scaled', 'object:rotated', 'object:moving', 'text:changed', 'after:render']

    ;['front', 'back'].forEach((partName) => {
      const canvas = canvases[partName]
      if (!canvas) return
      const updateHandler = () => updateTextureForPart(partName, canvas)
      events.forEach((event) => canvas.on(event, updateHandler))
      cleanupFunctions.push(() => events.forEach((event) => canvas.off(event, updateHandler)))
    })

    return () => {
      cleanupFunctions.forEach((cleanup) => cleanup())
      Object.keys(designTexturesRef.current).forEach((partName) => {
        if (designTexturesRef.current[partName]) {
          designTexturesRef.current[partName].dispose()
          designTexturesRef.current[partName] = null
        }
      })
    }
  }, [canvases, modelLoaded])

  useEffect(() => {
    if (!rendererRef.current || !cameraRef.current || !bagRef.current) return

    const handleClick = (event) => {
      const rect = rendererRef.current.domElement.getBoundingClientRect()
      const x = ((event.clientX - rect.left) / rect.width) * 2 - 1
      const y = -((event.clientY - rect.top) / rect.height) * 2 + 1

      const raycaster = new THREE.Raycaster()
      raycaster.setFromCamera({ x, y }, cameraRef.current)

      const intersects = raycaster.intersectObjects(bagRef.current.children, true)
      if (intersects.length > 0) {
        const hit = intersects[0]
        const clickedMesh = hit.object
        const part = clickedMesh.userData.partName || null
        if (part && onPartSelect) {
          onPartSelect(part)
        }
      }
    }

    rendererRef.current.domElement.addEventListener('click', handleClick)
    return () => {
      rendererRef.current?.domElement.removeEventListener('click', handleClick)
    }
  }, [onPartSelect])

  return (
    <div className="poster-viewer-container">
      <div ref={mountRef} style={{ width: '100%', height: '100%' }} />
      {selectedPart && (
        <div style={{
          position: 'absolute',
          top: '20px',
          right: '10px',
          padding: '8px 12px',
          backgroundColor: 'rgba(0,0,0,0.7)',
          color: 'white',
          borderRadius: '4px',
          fontSize: '12px',
          zIndex: 10
        }}>
          Selected: {selectedPart.charAt(0).toUpperCase() + selectedPart.slice(1)}
        </div>
      )}
    </div>
  )
}