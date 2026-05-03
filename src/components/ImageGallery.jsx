import React, { useState, useEffect, useMemo } from 'react'
import { Upload, Trash2, Image as ImageIcon, Plus, Brain } from 'lucide-react'
import { fabric } from 'fabric'
import toast from 'react-hot-toast'
import ImageAnalyzer from './ImageAnalyzer'

export default function ImageGallery({ fabricCanvas }) {
  const [images, setImages] = useState([])
  const [selectedImage, setSelectedImage] = useState(null)
  const [analyzingImage, setAnalyzingImage] = useState(null)
  const [galleryLoaded, setGalleryLoaded] = useState(false)

  // Load images from localStorage on mount
  useEffect(() => {
    const savedImages = localStorage.getItem('uploadedImages')
    if (savedImages) {
      try {
        const parsedImages = JSON.parse(savedImages)
        setImages(Array.isArray(parsedImages) ? parsedImages : [])
      } catch (error) {
        console.error('Failed to load images:', error)
      }
    }
    setGalleryLoaded(true)
  }, [])

  useEffect(() => {
    const handleGeneratedImage = (event) => {
      const image = event.detail
      if (!image?.id || !image?.dataUrl) {
        return
      }

      setImages(prev => {
        if (prev.some(item => item.id === image.id)) {
          return prev
        }

        return [image, ...prev]
      })
      setSelectedImage(image)
      setAnalyzingImage(image)
    }

    window.addEventListener('printopia:image-generated', handleGeneratedImage)

    return () => {
      window.removeEventListener('printopia:image-generated', handleGeneratedImage)
    }
  }, [])

  // Save images to localStorage whenever they change
  useEffect(() => {
    if (!galleryLoaded) {
      return
    }

    localStorage.setItem('uploadedImages', JSON.stringify(images))
  }, [galleryLoaded, images])

  useEffect(() => {
    if (!selectedImage && images.length > 0) {
      setSelectedImage(images[0])
    }
  }, [images, selectedImage])

  const handleImageUpload = (e) => {
    const file = e.target.files[0]
    if (!file) return

    if (!file.type.startsWith('image/')) {
      toast.error('Please upload an image file')
      return
    }

    const reader = new FileReader()
    reader.onload = (event) => {
      const imageData = {
        id: Date.now(),
        name: file.name,
        dataUrl: event.target.result,
        uploadedAt: new Date().toISOString(),
        size: file.size
      }

      setImages(prev => [imageData, ...prev])
      setSelectedImage(imageData)
      setAnalyzingImage(imageData)
      toast.success('Image saved to gallery!')
    }

    reader.onerror = () => {
      toast.error('Failed to read image')
    }

    reader.readAsDataURL(file)
    e.target.value = ''
  }

  const addImageToCanvas = (image) => {
    if (!fabricCanvas) {
      toast.error('Canvas not ready')
      return
    }

    fabric.Image.fromURL(image.dataUrl, (img) => {
      const canvasWidth = fabricCanvas.width
      const canvasHeight = fabricCanvas.height
      const maxSize = Math.min(canvasWidth, canvasHeight) * 0.5

      const scale = Math.min(maxSize / img.width, maxSize / img.height)

      img.scale(scale)
      img.set({
        left: canvasWidth / 2,
        top: canvasHeight / 2,
        originX: 'center',
        originY: 'center',
        selectable: true,
        hasControls: true,
        hasBorders: true
      })

      fabricCanvas.add(img)
      fabricCanvas.setActiveObject(img)
      fabricCanvas.renderAll()
      toast.success('Image added to canvas!')
    })
  }

  const deleteImage = (id) => {
    setImages(prev => prev.filter(img => img.id !== id))
    if (selectedImage?.id === id) {
      setSelectedImage(null)
    }
    toast.success('Image removed from gallery')
  }

  const clearAllImages = () => {
    if (images.length === 0) return
    
    if (window.confirm('Are you sure you want to clear all images?')) {
      setImages([])
      setSelectedImage(null)
      localStorage.removeItem('uploadedImages')
      toast.success('All images cleared')
    }
  }

  const formatFileSize = (bytes) => {
    if (bytes < 1024) return bytes + ' B'
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB'
    return (bytes / 1048576).toFixed(1) + ' MB'
  }

  const handleAnalysisComplete = (imageId, results) => {
    const analyzedAt = new Date().toISOString()

    setImages(prev => prev.map(item => (
      item.id === imageId
        ? { ...item, analysis: results, analyzedAt }
        : item
    )))

    setSelectedImage(prev => (
      prev && prev.id === imageId
        ? { ...prev, analysis: results, analyzedAt }
        : prev
    ))
  }

  const imageSummary = useMemo(() => {
    const totalCount = images.length
    const totalBytes = images.reduce((sum, item) => sum + (item.size || 0), 0)
    const latest = images.length > 0 ? images[0] : null
    const recentNames = images.slice(0, 5).map(item => item.name)
    const analyzedFiles = images.filter(item => !!item.analysis).length
    const warningFiles = images.filter(item => (item.analysis?.copyright?.warnings?.length || 0) > 0).length
    const totalWarnings = images.reduce((sum, item) => sum + (item.analysis?.copyright?.warnings?.length || 0), 0)
    const riskyFiles = images.filter(item => ['medium', 'high'].includes(item.analysis?.copyright?.risk)).length

    return {
      totalCount,
      totalBytes,
      latest,
      recentNames,
      analyzedFiles,
      warningFiles,
      totalWarnings,
      riskyFiles
    }
  }, [images])

  return (
    <div className="card p-6 shadow-lg">
      <div className="flex items-center justify-between mb-4">
        <div className="flex items-center gap-2">
          <ImageIcon className="w-5 h-5 text-indigo-600" />
          <h3 className="text-lg font-bold text-gray-800">My Images</h3>
          <span className="text-sm text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">
            {images.length}
          </span>
        </div>
        {images.length > 0 && (
          <button
            onClick={clearAllImages}
            className="text-xs text-red-600 hover:text-red-700 flex items-center gap-1"
          >
            <Trash2 className="w-3 h-3" />
            Clear All
          </button>
        )}
      </div>

      {/* Upload Button */}
      <label className="w-full bg-[#6d0e09] hover:bg-[#8b1612] text-white py-3 rounded-lg font-bold transition-all flex items-center justify-center cursor-pointer mb-4 shadow-md group">
        <Upload className="w-4 h-4 mr-2 group-hover:scale-110 transition-transform" />
        Upload New Image
        <input
          type="file"
          accept="image/*"
          onChange={handleImageUpload}
          className="hidden"
        />
      </label>

      {imageSummary.totalCount > 0 && (
        <div className="mb-4 rounded-lg border border-indigo-100 bg-indigo-50 p-3">
          <p className="text-sm font-semibold text-indigo-900 mb-2">Image Stack Summary</p>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-indigo-900 mb-2">
            <div className="bg-white rounded px-2 py-1 border border-indigo-100">
              <span className="font-semibold">Total Images:</span> {imageSummary.totalCount}
            </div>
            <div className="bg-white rounded px-2 py-1 border border-indigo-100">
              <span className="font-semibold">Total Size:</span> {formatFileSize(imageSummary.totalBytes)}
            </div>
            <div className="bg-white rounded px-2 py-1 border border-indigo-100">
              <span className="font-semibold">Latest Upload:</span>{' '}
              {imageSummary.latest ? new Date(imageSummary.latest.uploadedAt).toLocaleString() : 'N/A'}
            </div>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-indigo-900 mb-2">
            <div className="bg-white rounded px-2 py-1 border border-indigo-100">
              <span className="font-semibold">Analyzed Files:</span> {imageSummary.analyzedFiles}
            </div>
            <div className="bg-white rounded px-2 py-1 border border-amber-200 bg-amber-50">
              <span className="font-semibold">Copyright Warning Files:</span> {imageSummary.warningFiles}
            </div>
            <div className="bg-white rounded px-2 py-1 border border-red-200 bg-red-50">
              <span className="font-semibold">Total Copyright Warnings:</span> {imageSummary.totalWarnings}
            </div>
          </div>
          <div className="text-[11px] text-indigo-700 mb-2">
            Risky files (medium/high): <span className="font-semibold">{imageSummary.riskyFiles}</span>
          </div>
          <div className="bg-white rounded p-2 border border-indigo-100">
            <p className="text-xs font-semibold text-indigo-800 mb-1">Recent files:</p>
            <ul className="text-xs text-indigo-700 space-y-0.5">
              {imageSummary.recentNames.map((name, index) => (
                <li key={`${name}-${index}`} className="truncate">• {name}</li>
              ))}
            </ul>
          </div>
        </div>
      )}

      {/* Images Grid */}
      {images.length === 0 ? (
        <div className="text-center py-8 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
          <ImageIcon className="w-12 h-12 text-gray-400 mx-auto mb-2" />
          <p className="text-sm text-gray-500 mb-1">No images yet</p>
          <p className="text-xs text-gray-400">Upload images to your gallery</p>
        </div>
      ) : (
        <>
          <div className="grid grid-cols-3 gap-2 max-h-64 overflow-y-auto">
            {images.map((image) => (
              <div
                key={image.id}
                className={`relative group cursor-pointer rounded-lg overflow-hidden border-2 transition-all ${
                  selectedImage?.id === image.id
                    ? 'border-indigo-500 shadow-md'
                    : 'border-gray-200 hover:border-indigo-300'
                }`}
                onClick={() => setSelectedImage(image)}
              >
                <img
                  src={image.dataUrl}
                  alt={image.name}
                  className="w-full h-20 object-cover"
                />
                <div className="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition-all flex items-center justify-center">
                  <button
                    onClick={(e) => {
                      e.stopPropagation()
                      addImageToCanvas(image)
                    }}
                    className="opacity-0 group-hover:opacity-100 bg-white text-indigo-600 rounded-full p-2 shadow-lg transform scale-90 group-hover:scale-100 transition-all"
                  >
                    <Plus className="w-4 h-4" />
                  </button>
                </div>
                <button
                  onClick={(e) => {
                    e.stopPropagation()
                    setAnalyzingImage(image)
                  }}
                  className="absolute bottom-1 left-1 bg-purple-600 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity"
                  title="Analyze image"
                >
                  <Brain className="w-3 h-3" />
                </button>
                <button
                  onClick={(e) => {
                    e.stopPropagation()
                    deleteImage(image.id)
                  }}
                  className="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity"
                >
                  <Trash2 className="w-3 h-3" />
                </button>
              </div>
            ))}
          </div>

          {/* Selected Image Details */}
          {selectedImage && (
            <div className="mt-4 p-3 bg-indigo-50 rounded-lg border border-indigo-200">
              <div className="flex items-start justify-between mb-2">
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-semibold text-gray-800 truncate">
                    {selectedImage.name}
                  </p>
                  <p className="text-xs text-gray-500">
                    {formatFileSize(selectedImage.size)} • {new Date(selectedImage.uploadedAt).toLocaleDateString()}
                  </p>
                </div>
              </div>
              <div className="space-y-2">
                <button
                  onClick={() => addImageToCanvas(selectedImage)}
                  className="w-full text-sm font-bold flex items-center justify-center bg-[#6d0e09] hover:bg-[#8b1612] text-white py-2 rounded-lg transition-colors shadow-sm"
                >
                  <Plus className="w-4 h-4 mr-1" />
                  Add to Canvas
                </button>

                <button
                  onClick={() => setAnalyzingImage(selectedImage)}
                  className="w-full text-sm font-bold flex items-center justify-center bg-[#8b1612] hover:bg-[#6d0e09] text-white py-2 rounded-lg transition-colors shadow-sm"
                >
                  <Brain className="w-4 h-4 mr-1" />
                  AI Analysis
                </button>
              </div>
            </div>
          )}

          <p className="text-xs text-gray-500 mt-3 text-center">
            💾 Images stored locally in your browser
          </p>
        </>
      )}

      {analyzingImage && (
        <div className="mt-4">
          <ImageAnalyzer
            image={analyzingImage}
            onClose={() => setAnalyzingImage(null)}
            autoStart
            inline
            onAnalysisComplete={handleAnalysisComplete}
          />
        </div>
      )}
    </div>
  )
}
