import React, { useEffect, useRef, useState } from 'react'
import * as THREE from 'three'
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js'
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'

export default function MugViewer({ mugColor, designImage, canvases, partColors, selectedPart, onPartSelect }) {
  const mountRef = useRef(null)
  const sceneRef = useRef(null)
  const cameraRef = useRef(null)
  const rendererRef = useRef(null)
  const mugRef = useRef(null)
  const designTexturesRef = useRef({
    body: null,
    handle: null,
    front: null,
    bottom: null
  })
  const partMaterialsRef = useRef({
    body: new Set(),
    handle: new Set(),
    front: new Set(),
    bottom: new Set()
  })
  const bodyColorMaterialsRef = useRef(new Set())
  const mugLoadedRef = useRef(false)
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
    if (partName === 'bottom') {
      texture.wrapS = THREE.ClampToEdgeWrapping;
      texture.wrapT = THREE.ClampToEdgeWrapping;
      texture.offset.x = 1.5;
      texture.offset.y = -0.25;
      texture.repeat.set(-1, 1);
    } else {
      // Keep wrap settings for the body cylinder
      texture.wrapS = THREE.RepeatWrapping;
      texture.wrapT = THREE.ClampToEdgeWrapping;
      texture.offset.x = 1.5;
      texture.offset.y = -0.25;
      texture.repeat.set(-1, 1);
    }
  }

  const resetPartMaterials = () => {
    partMaterialsRef.current = {
      body: new Set(),
      handle: new Set(),
      front: new Set(),
      bottom: new Set()
    }
    bodyColorMaterialsRef.current = new Set()
  }

  const registerPartMaterial = (partName, material) => {
    if (!material || !partMaterialsRef.current[partName]) return
    partMaterialsRef.current[partName].add(material)
  }

  const registerBodyColorMaterial = (material) => {
    if (!material) return
    bodyColorMaterialsRef.current.add(material)
  }

  const resolvePartNameFromMaterial = (child, material) => {
    const meshName = (child?.name || '').toLowerCase();
    const materialName = (material?.name || '').toLowerCase();
    // Match GLB structure exactly
    if (materialName === 'front' || meshName === 'object_0_1') return 'front';
    if (materialName === 'handle' || meshName === 'object_0_2') return 'handle';
    if (materialName === 'bottom' || meshName === 'object_0_3') return 'bottom';
    if (materialName === 'material.002' || meshName === 'object_0') return 'body';
    return null;
  }

  const logLoadedMugMeshes = (mug) => {
    const meshRows = []

    mug.traverse((child) => {
      if (!child.isMesh) return

      const materials = Array.isArray(child.material) ? child.material : [child.material]
      meshRows.push({
        meshName: child.name || '(unnamed)',
        materialNames: materials.map((material) => material?.name || '(unnamed)').join(', '),
        assignedPartName: child.userData?.partName || '(none)'
      })
    })

    console.table(meshRows)
    console.log('MugViewer: mesh names and assigned parts above. Match these to bottom/front/handle.')
  }

  const applyTexturesToCurrentMug = () => {
    const { front, handle, bottom, body } = partMaterialsRef.current;

    const applyPartTexture = (partName, materialSet) => {
      const texture = designTexturesRef.current[partName] || null;
      materialSet.forEach((material) => {
      if (!material) return;
      material.map = texture;
      material.color.set(texture ? '#ffffff' : (partColors?.[partName] || '#ffffff'));
      material.transparent = false;     
      material.depthWrite = true;   
      material.side = THREE.DoubleSide;
      material.alphaTest = 0;
      material.opacity = 1;
      material.metalness = 0.0; 
      material.roughness = 0.3;
      material.needsUpdate = true;
  });
};

    applyPartTexture('front', front);
    applyPartTexture('handle', handle);
    applyPartTexture('bottom', bottom);

    body.forEach((material) => {
      if (!material) return;
      material.map = null;
      material.transparent = false;
      material.opacity = 1;
      material.alphaTest = 0;
      material.color?.set(partColors?.body || mugColor || '#ffffff');
      material.needsUpdate = true;
    });

    bodyColorMaterialsRef.current.forEach((material) => {
      if (!material) return;
      material.map = null;
      material.transparent = false;
      material.opacity = 1;
      material.alphaTest = 0;
      material.color?.set(partColors?.body || mugColor || '#ffffff');
      material.needsUpdate = true;
    });
  }

  useEffect(() => {
    if (!mountRef.current) return

    console.log('MugViewer: Initializing Three.js scene')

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
    camera.position.set(0, 0, 8)
    cameraRef.current = camera

    // Renderer setup
    const renderer = new THREE.WebGLRenderer({ antialias: true })
    renderer.setSize(mountRef.current.clientWidth, mountRef.current.clientHeight)
    mountRef.current.appendChild(renderer.domElement)
    rendererRef.current = renderer
    console.log('MugViewer: Renderer created and attached')

    // Add OrbitControls for mouse interaction
    const controls = new OrbitControls(camera, renderer.domElement)
    controls.enableDamping = true
    controls.dampingFactor = 0.05
    controls.enableZoom = true
    controls.enablePan = true
    controls.minDistance = 2
    controls.maxDistance = 10
    console.log('MugViewer: OrbitControls enabled')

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

    // Load the mug model.
    const loader = new GLTFLoader()
    const dracoLoader = new DRACOLoader()
    dracoLoader.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.6/')
    loader.setDRACOLoader(dracoLoader)
    
    const setupLoadedMug = (gltf) => {
        console.log('MugViewer: GLB model loaded successfully')
        
        const mug = gltf.scene
        mug.scale.set(2, 2, 2)
        mug.position.set(0, 0, 0)
        mug.rotation.y = Math.PI / 2;
        scene.add(mug)
        mugRef.current = mug
        mugLoadedRef.current = true
        resetPartMaterials()

        console.groupCollapsed('MugViewer: GLB mesh/material debug')
        mug.traverse((child) => {
          if (!child.isMesh) return

            const firstMaterial = Array.isArray(child.material) ? child.material[0] : child.material
            const originalMaterialName = firstMaterial?.name || ''
          const meshName = child.name || ''
          const materialNames = Array.isArray(child.material)
            ? child.material.map((material) => material?.name || '(unnamed)').join(', ')
            : (child.material?.name || '(unnamed)')

          console.log('MugViewer mesh:', {
            meshName,
            materialNames,
            materialCount: Array.isArray(child.material) ? child.material.length : 1,
            partNameBeforeAssign: child.userData?.partName || null
          })

     
          if (false) {} else {
            const sourceMaterials = Array.isArray(child.material) ? child.material : [child.material]
            const clonedMaterials = sourceMaterials.map((material) => {
            const cloned = material?.clone?.() || material;
            if (cloned) {
              cloned.metalness = 0.0; // Ceramic is not metal
              cloned.roughness = 0.4; // Gives it a nice smooth finish
              cloned.emissiveIntensity = 0.5; // Optional: helps brighten the material in shadows
            }
            return cloned;
            })

            child.material = Array.isArray(child.material) ? clonedMaterials : clonedMaterials[0]

            const materialPartMap = clonedMaterials.map((material) => {
              const materialName = (material?.name || '').toLowerCase()

              if (materialName.includes('material.002')) {
                registerBodyColorMaterial(material)
                material.color?.set(partColors?.body || mugColor || '#ffffff')
                material.map = null
                material.needsUpdate = true
                return null
              }

              const resolvedPart = resolvePartNameFromMaterial(child, material) || 'body'
              if (material) {
                registerPartMaterial(resolvedPart, material)
              }
              return resolvedPart
            })
            const partName = materialPartMap[0] || 'body'

            child.userData.isMug = true
            child.userData.partName = partName
            child.userData.materialPartMap = materialPartMap
            child.userData.isPrintable = materialPartMap.some((part) => part === 'front' || part === 'bottom' || part === 'handle')

            forEachMaterial(child.material, (material) => {
              if (!material) return
              if ((material.name || '').toLowerCase().includes('material.002')) {
                registerBodyColorMaterial(material)
                material.color?.set(partColors?.body || mugColor || '#ffffff')
                material.map = null
                material.metalness = 0.0; 
                material.roughness = 0.3;
                material.needsUpdate = true
                return
              }

              const resolvedPart = resolvePartNameFromMaterial(child, material) || 'body'
              if (resolvedPart === 'body') {
                material.color?.set(partColors?.body || mugColor || '#ffffff')
                material.map = null
                material.metalness = 0.0;
                material.roughness = 0.3;
              }
              material.needsUpdate = true
            })

            console.log('MugViewer assigned mug part:', {
              meshName,
              partName,
              materialPartMap,
              originalMaterialName
            })
          }
        })
        console.groupEnd()

        // Re-apply any existing part textures immediately after loading the mug.
        applyTexturesToCurrentMug()
        
        setModelLoaded(true)
    }

// We are going to try every possible path until one works
const modelUrls = ['./models/mug.glb', './mug.glb', './public/models/mug.glb', '/mug.glb', 'mug.glb'];

const loadModelAt = (index) => {
  if (index >= modelUrls.length) {
    console.error('CRITICAL: Mug model not found in ANY folder. Please check C:/xampp/htdocs/printopia/');
    return;
  }

  const url = modelUrls[index];
  console.log(`Attempting to load mug from: ${url}`);

  loader.load(
    url,
    (gltf) => {
      console.log(`SUCCESS! Loaded from: ${url}`);
      setupLoadedMug(gltf);
    },
    undefined,
    (error) => {
      console.warn(`Failed at ${url}, trying next path...`);
      loadModelAt(index + 1); // If one fails, try the next one automatically
    }
  );
};

loadModelAt(0);

    // Animation loop
    const animate = () => {
      requestAnimationFrame(animate)
      controls.update()
      
      Object.keys(designTexturesRef.current).forEach(part => {
        if (designTexturesRef.current[part]) {
          designTexturesRef.current[part].needsUpdate = true
        }
      })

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
    if (mugRef.current && partColors && modelLoaded) {
      console.log('MugViewer: Updating part colors:', partColors)
      applyTexturesToCurrentMug()
    }
  }, [mugColor, partColors, modelLoaded])

  // Update design textures from canvases
  useEffect(() => {
    if (!canvases || !mugRef.current || !modelLoaded) {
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
      
      applyTexturesToCurrentMug()
    }

    const updateAllTextures = () => {
      Object.keys(canvases).forEach(partName => {
        if (canvases[partName]) {
          updateTextureForPart(partName, canvases[partName])
        }
      })

      applyTexturesToCurrentMug()
    }

    setTimeout(updateAllTextures, 100)

    const cleanupFunctions = []
    const events = ['object:modified', 'object:added', 'object:removed', 'object:scaled', 'object:rotated', 'object:moving', 'text:changed', 'after:render']
    
    Object.keys(canvases).forEach(partName => {
      const canvas = canvases[partName]
      if (canvas) {
        const updateHandler = () => updateTextureForPart(partName, canvas)
        events.forEach(event => canvas.on(event, updateHandler))
        cleanupFunctions.push(() => {
          events.forEach(event => canvas.off(event, updateHandler))
        })
      }
    })

    return () => {
      cleanupFunctions.forEach(cleanup => cleanup())
      Object.keys(designTexturesRef.current).forEach(part => {
        if (designTexturesRef.current[part]) {
          designTexturesRef.current[part].dispose()
          designTexturesRef.current[part] = null
        }
      })
    }
  }, [canvases, modelLoaded])



  // Handle clicks on mug parts
  useEffect(() => {
    if (!rendererRef.current || !cameraRef.current || !mugRef.current) return

    const handleClick = (event) => {
      const rect = rendererRef.current.domElement.getBoundingClientRect()
      const x = ((event.clientX - rect.left) / rect.width) * 2 - 1
      const y = -((event.clientY - rect.top) / rect.height) * 2 + 1

      const raycaster = new THREE.Raycaster()
      raycaster.setFromCamera({ x, y }, cameraRef.current)

      const intersects = raycaster.intersectObjects(mugRef.current.children, true)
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
    <div className="mug-viewer-container">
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
