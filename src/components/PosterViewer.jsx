import React, { useEffect, useRef, useState } from 'react'
import * as THREE from 'three'
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js'
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'

export default function PosterViewer({ frameColor, mattingColor, designImage, canvases, partColors, selectedPart, onPartSelect }) {
  const mountRef = useRef(null)
  const sceneRef = useRef(null)
  const cameraRef = useRef(null)
  const rendererRef = useRef(null)
  const posterRef = useRef(null)
  const designTexturesRef = useRef({
    image: null
  })
  const partMaterialsRef = useRef({
    frame: new Set(),
    matting: new Set(),
    image: new Set()
  })
  const posterLoadedRef = useRef(false)
  const [modelLoaded, setModelLoaded] = useState(false)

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

    const texture = new THREE.CanvasTexture(canvasElement)
    texture.colorSpace = THREE.SRGBColorSpace
    texture.generateMipmaps = false
    texture.minFilter = THREE.LinearFilter
    texture.magFilter = THREE.LinearFilter
    texture.needsUpdate = true
    return texture
  }

  const configureTextureForPart = (texture, partName) => {
    texture.needsUpdate = true
    texture.flipY = true
    texture.wrapS = THREE.ClampToEdgeWrapping
    texture.wrapT = THREE.ClampToEdgeWrapping
    if (partName === 'image') {
      texture.offset.set(1, 0)
      texture.repeat.set(1, 1)
      return
    }

    texture.offset.set(0, 0)
    texture.repeat.set(1, 1)
  }

  const resetPartMaterials = () => {
    partMaterialsRef.current = {
      frame: new Set(),
      matting: new Set(),
      image: new Set()
    }
  }

  const registerPartMaterial = (partName, material) => {
    if (!material || !partMaterialsRef.current[partName]) return
    partMaterialsRef.current[partName].add(material)
  }

  const resolvePartNameFromMaterial = (child, material) => {
    const meshName = (child?.name || '').toLowerCase()
    const materialName = (material?.name || '').toLowerCase()
    if (materialName === 'material_frame' || meshName === 'object_2') return 'frame'
    if (materialName === 'material_matting' || meshName === 'object_4') return 'matting'
    if (materialName === 'facepsoter' || meshName === 'object_3') return 'image'
    return null
  }

  const applyTexturesToCurrentPoster = () => {
    const { frame, matting, image } = partMaterialsRef.current

    // Apply frame color
    frame.forEach((material) => {
      if (!material) return
      material.map = null
      material.color.set(partColors?.frame || frameColor || '#ffffff')
      material.transparent = false
      material.side = THREE.DoubleSide
      material.opacity = 1
      material.needsUpdate = true
    })

    // Apply matting color
    matting.forEach((material) => {
      if (!material) return
      material.map = null
      material.color.set(partColors?.matting || mattingColor || '#ffffff')
      material.transparent = false
      material.side = THREE.DoubleSide
      material.opacity = 1
      material.needsUpdate = true
    })

    // Apply image texture
    image.forEach((material) => {
      if (!material) return
      material.map = designTexturesRef.current.image || null
      material.color.set(designTexturesRef.current.image ? '#ffffff' : '#f0f0f0')
      material.transparent = false
      material.side = THREE.DoubleSide
      material.alphaTest = 0
      material.opacity = 1
      material.needsUpdate = true
    })
  }

  useEffect(() => {
    if (!mountRef.current) return

    console.log('PosterViewer: Initializing Three.js scene')

    // Scene setup
    const scene = new THREE.Scene()
    scene.background = new THREE.Color(0xfafafa)
    sceneRef.current = scene

    // Camera setup
    const camera = new THREE.PerspectiveCamera(
      75,
      mountRef.current.clientWidth / mountRef.current.clientHeight,
      0.1,
      1000
    )
    camera.position.set(0, 0, 5)
    cameraRef.current = camera

    // Renderer setup
    const renderer = new THREE.WebGLRenderer({ antialias: true })
    renderer.setSize(mountRef.current.clientWidth, mountRef.current.clientHeight)
    mountRef.current.appendChild(renderer.domElement)
    rendererRef.current = renderer

    // Add OrbitControls for mouse interaction
    const controls = new OrbitControls(camera, renderer.domElement)
    controls.enableDamping = true
    controls.dampingFactor = 0.05
    controls.enableZoom = true
    controls.enablePan = true
    controls.minDistance = 1
    controls.maxDistance = 8

    // Lighting
    const ambientLight = new THREE.AmbientLight(0xffffff, 1.2)
    scene.add(ambientLight)

    const hemisphereLight = new THREE.HemisphereLight(0xffffff, 0xe8e8e8, 1.1)
    scene.add(hemisphereLight)

    const directionalLight1 = new THREE.DirectionalLight(0xffffff, 0.6)
    directionalLight1.position.set(5, 5, 5)
    scene.add(directionalLight1)

    const directionalLight2 = new THREE.DirectionalLight(0xffffff, 0.4)
    directionalLight2.position.set(-5, 3, -5)
    scene.add(directionalLight2)

    // Load the poster model
    const loader = new GLTFLoader()
    const dracoLoader = new DRACOLoader()
    dracoLoader.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.6/')
    loader.setDRACOLoader(dracoLoader)

    const setupLoadedPoster = (gltf) => {
      console.log('PosterViewer: GLB model loaded successfully')

      const poster = gltf.scene
      poster.scale.set(1, 1, 1)
      poster.position.set(0, -1.5, 0)
      scene.add(poster)
      posterRef.current = poster
      posterLoadedRef.current = true
      resetPartMaterials()

      console.groupCollapsed('PosterViewer: GLB mesh/material debug')
      poster.traverse((child) => {
        if (!child.isMesh) return

        const sourceMaterials = Array.isArray(child.material) ? child.material : [child.material]
        const clonedMaterials = sourceMaterials.map((material) => {
          const cloned = material?.clone?.() || material
          if (cloned) {
            cloned.metalness = 0.0
            cloned.roughness = 0.4
            cloned.emissive.set(0x000000)
            cloned.emissiveIntensity = 0.5
          }
          return cloned
        })

        child.material = Array.isArray(child.material) ? clonedMaterials : clonedMaterials[0]

        const materialPartMap = clonedMaterials.map((material) => {
          const resolvedPart = resolvePartNameFromMaterial(child, material) || null
          if (material && resolvedPart) {
            registerPartMaterial(resolvedPart, material)
          }
          return resolvedPart
        })

        const partName = materialPartMap[0] || null
        child.userData.isPoster = true
        child.userData.partName = partName

        console.log('PosterViewer assigned poster part:', {
          meshName: child.name,
          partName,
          materialPartMap
        })
      })
      console.groupEnd()

      applyTexturesToCurrentPoster()
      setModelLoaded(true)
    }

    const modelUrls = ['./models/poster.glb', './poster.glb', './public/models/poster.glb', '/poster.glb', 'poster.glb']

    const loadModelAt = (index) => {
      if (index >= modelUrls.length) {
        console.error('CRITICAL: Poster model not found in ANY folder. Please check C:/xampp/htdocs/printopia/')
        return
      }

      const url = modelUrls[index]
      console.log(`Attempting to load poster from: ${url}`)

      loader.load(
        url,
        (gltf) => {
          console.log(`SUCCESS! Loaded from: ${url}`)
          setupLoadedPoster(gltf)
        },
        undefined,
        (error) => {
          console.warn(`Failed at ${url}, trying next path...`)
          loadModelAt(index + 1)
        }
      )
    }

    loadModelAt(0)

    // Animation loop
    const animate = () => {
      requestAnimationFrame(animate)
      controls.update()

      if (designTexturesRef.current.image) {
        designTexturesRef.current.image.needsUpdate = true
      }

      renderer.render(scene, camera)
    }
    animate()

    // Handle resize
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

  // Update part colors
  useEffect(() => {
    if (posterRef.current && partColors && modelLoaded) {
      console.log('PosterViewer: Updating part colors:', partColors)
      applyTexturesToCurrentPoster()
    }
  }, [frameColor, mattingColor, partColors, modelLoaded])

  // Update design textures from canvas
  useEffect(() => {
    if (!canvases || !posterRef.current || !modelLoaded) {
      return
    }

    const updateTextureForPart = (partName, canvas) => {
      if (!canvas) return

      const texture = createTextureFromCanvas(canvas)
      if (!texture) return

      configureTextureForPart(texture, partName)

      if (designTexturesRef.current[partName]) {
        designTexturesRef.current[partName].dispose()
      }
      designTexturesRef.current[partName] = texture

      applyTexturesToCurrentPoster()
    }

    const updateAllTextures = () => {
      if (canvases.image) {
        updateTextureForPart('image', canvases.image)
      }
      applyTexturesToCurrentPoster()
    }

    setTimeout(updateAllTextures, 100)

    const cleanupFunctions = []
    const events = ['object:modified', 'object:added', 'object:removed', 'object:scaled', 'object:rotated', 'object:moving', 'text:changed', 'after:render']

    if (canvases.image) {
      const canvas = canvases.image
      const updateHandler = () => updateTextureForPart('image', canvas)
      events.forEach(event => canvas.on(event, updateHandler))
      cleanupFunctions.push(() => {
        events.forEach(event => canvas.off(event, updateHandler))
      })
    }

    return () => {
      cleanupFunctions.forEach(cleanup => cleanup())
      if (designTexturesRef.current.image) {
        designTexturesRef.current.image.dispose()
        designTexturesRef.current.image = null
      }
    }
  }, [canvases, modelLoaded])

  // Handle clicks on poster parts
  useEffect(() => {
    if (!rendererRef.current || !cameraRef.current || !posterRef.current) return

    const handleClick = (event) => {
      const rect = rendererRef.current.domElement.getBoundingClientRect()
      const x = ((event.clientX - rect.left) / rect.width) * 2 - 1
      const y = -((event.clientY - rect.top) / rect.height) * 2 + 1

      const raycaster = new THREE.Raycaster()
      raycaster.setFromCamera({ x, y }, cameraRef.current)

      const intersects = raycaster.intersectObjects(posterRef.current.children, true)
      if (intersects.length > 0) {
        const hit = intersects[0]
        const clickedMesh = hit.object
        let clickedPart = clickedMesh.userData.partName || null

        if (clickedMesh.material && hit.face && Number.isInteger(hit.face.materialIndex)) {
          const materials = Array.isArray(clickedMesh.material) ? clickedMesh.material : [clickedMesh.material]
          const material = materials[hit.face.materialIndex]
          clickedPart = resolvePartNameFromMaterial(clickedMesh, material) || clickedPart
        }

        if (clickedPart && onPartSelect) {
          onPartSelect(clickedPart)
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
