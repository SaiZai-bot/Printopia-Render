import React, { useEffect, useRef, useState } from 'react'
import * as THREE from 'three'
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js'
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js'
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js'

export default function OrderDesignViewer({ fileUrl, product }) {
  const mountRef = useRef(null)
  const sceneRef = useRef(null)
  const rendererRef = useRef(null)
  const cameraRef = useRef(null)
  const modelRef = useRef(null)
  const [error, setError] = useState(null)

  const MODEL_MAP = {
    mug: '/models/mug.glb',
    poster: '/models/poster.glb',
    tote: '/models/Tote-Bag.glb',
    plaque: '/models/Plaque-D.glb'
  }

  useEffect(() => {
    if (!mountRef.current) return

    const w = mountRef.current.clientWidth || 400
    const h = mountRef.current.clientHeight || 300

    const scene = new THREE.Scene()
    scene.background = new THREE.Color(0xf7f8fb)
    sceneRef.current = scene

    const camera = new THREE.PerspectiveCamera(50, w / h, 0.01, 2000)
    camera.position.set(0, 0, 3)
    cameraRef.current = camera

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true })
    renderer.setSize(w, h)
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2))
    mountRef.current.appendChild(renderer.domElement)
    rendererRef.current = renderer

    const controls = new OrbitControls(camera, renderer.domElement)
    controls.enableDamping = true
    controls.target.set(0, 0, 0)

    scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.0))
    const d = new THREE.DirectionalLight(0xffffff, 0.6); d.position.set(5, 10, 7); scene.add(d)

    const draco = new DRACOLoader()
    draco.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.6/')
    const loader = new GLTFLoader()
    loader.setDRACOLoader(draco)

    const textureLoader = new THREE.TextureLoader()

    let mounted = true

    const isJson = (u) => !!String(u).match(/\.json(\?.*)?$/i)
    const isImage = (u) => !!String(u).match(/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i)
    const isModel = (u) => !!String(u).match(/\.(glb|gltf|obj|fbx)(\?.*)?$/i)

    const applyTextureToFront = (scene, tex) => {
      scene.traverse((child) => {
        if (!child.isMesh) return
        const name = (child.name || '').toLowerCase()
        if (name.includes('front') || name.includes('front-view') || name.includes('object_52_3')) {
          child.material = Array.isArray(child.material) ? child.material : child.material
          child.material.map = tex
          child.material.needsUpdate = true
        }
      })
    }

    const frameObject = (obj) => {
      const box = new THREE.Box3().setFromObject(obj)
      const size = box.getSize(new THREE.Vector3())
      const center = box.getCenter(new THREE.Vector3())
      const maxDim = Math.max(size.x, size.y, size.z)
      if (maxDim > 0) {
        const fov = camera.fov * (Math.PI / 180)
        const camDist = Math.abs(maxDim / (2 * Math.tan(fov / 2))) * 1.25
        camera.position.copy(new THREE.Vector3(center.x, center.y, center.z + camDist))
        camera.near = Math.max(0.001, camDist / 100)
        camera.far = camDist * 100
        camera.updateProjectionMatrix()
        controls.target.copy(center)
        controls.update()
      }
    }

    const loadModel = (modelUrl, textureUrl, color) => {
      loader.load(modelUrl,
        (gltf) => {
          if (!mounted) return
          if (modelRef.current) scene.remove(modelRef.current)
          const obj = gltf.scene
          obj.traverse((child) => { if (child.isMesh) child.castShadow = false })
          scene.add(obj)
          modelRef.current = obj
          if (textureUrl) {
            try {
              const tex = textureLoader.load(textureUrl, () => { tex.flipY = false; tex.needsUpdate = true })
              applyTextureToFront(obj, tex)
            } catch (e) { console.warn('texture load failed', e) }
          }
          if (color) {
            obj.traverse((child) => { if (child.isMesh) { try { child.material.color.set(color) } catch(e){} } })
          }
          frameObject(obj)
        }, undefined, (err) => {
          console.error('Model load error', err); setError('Model load failed')
        }
      )
    }

    const start = async () => {
      let textureUrl = null
      let modelUrl = null
      let color = null

      // If fileUrl is provided, try to interpret it
      if (fileUrl) {
        if (isJson(fileUrl)) {
          try {
            const resp = await fetch(fileUrl)
            const json = await resp.json()
            // try common keys
            textureUrl = json.texture || json.frontImage || json.image || json.canvasImage || null
            color = json.color || json.bodyColor || null
            // if JSON points directly to a model
            if (json.model) modelUrl = json.model
          } catch (e) {
            console.warn('Failed to fetch/parse JSON design', e)
          }
        } else if (isImage(fileUrl)) {
          textureUrl = fileUrl
        } else if (isModel(fileUrl)) {
          modelUrl = fileUrl
        }
      }

      // If model not set, pick product default
      if (!modelUrl) modelUrl = MODEL_MAP[product] || MODEL_MAP['mug']

      loadModel(modelUrl, textureUrl, color)
    }

    start()

    const animate = () => {
      if (!mounted) return
      requestAnimationFrame(animate)
      renderer.render(scene, camera)
    }
    animate()

    const onResize = () => {
      if (!mountRef.current) return
      const W = mountRef.current.clientWidth
      const H = mountRef.current.clientHeight
      camera.aspect = W / H
      camera.updateProjectionMatrix()
      renderer.setSize(W, H)
    }
    window.addEventListener('resize', onResize)

    return () => {
      mounted = false
      window.removeEventListener('resize', onResize)
      controls.dispose()
      if (renderer && renderer.domElement && mountRef.current) mountRef.current.removeChild(renderer.domElement)
      scene.clear()
    }
  }, [fileUrl, product])

  return (
    <div style={{ width: '100%', height: '100%' }}>
      <div ref={mountRef} style={{ width: '100%', height: '360px', borderRadius: 8, overflow: 'hidden', background: '#f8fbff' }} />
      {error && <div style={{color:'red',marginTop:8}}>{error}</div>}
    </div>
  )
}
