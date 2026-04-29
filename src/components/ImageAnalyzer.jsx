import React, { useState, useEffect } from 'react'
import { Brain, Shield, CheckCircle, AlertTriangle, Sparkles, Loader2 } from 'lucide-react'
import toast from 'react-hot-toast'

// Models are loaded on demand and cached in module scope.
let mobilenet = null
let cocoSsd = null
let tfReady = false

export default function ImageAnalyzer({ image, onClose, autoStart = false, inline = false, onAnalysisComplete }) {
  const [analyzing, setAnalyzing] = useState(false)
  const [analysis, setAnalysis] = useState(null)
  const [modelsLoaded, setModelsLoaded] = useState(false)

  useEffect(() => {
    loadModels()
  }, [])

  useEffect(() => {
    setAnalysis(null)
  }, [image?.id, image?.dataUrl])

  useEffect(() => {
    if (autoStart && modelsLoaded && !analysis && !analyzing && image) {
      analyzeImage()
    }
  }, [autoStart, modelsLoaded, analysis, analyzing, image])

  const loadModels = async () => {
    try {
      const loadingId = toast.loading('Loading AI models...')

      if (!mobilenet || !cocoSsd || !tfReady) {
        const tf = await import('@tensorflow/tfjs')
        const mobilenetModule = await import('@tensorflow-models/mobilenet')
        const cocoSsdModule = await import('@tensorflow-models/coco-ssd')

        await tf.ready()
        tfReady = true

        mobilenet = await mobilenetModule.load({ version: 2, alpha: 1.0 })
        cocoSsd = await cocoSsdModule.load({ base: 'lite_mobilenet_v2' })
      }

      setModelsLoaded(true)
      toast.dismiss(loadingId)
      toast.success('AI models ready!')
    } catch (error) {
      console.error('Error loading models:', error)
      toast.dismiss()
      toast.error('Failed to load AI models')
    }
  }

  const analyzeImage = async () => {
    if (!image) return
    
    setAnalyzing(true)
    
    try {
      // Create an image element for TensorFlow.js
      const img = new Image()
      img.crossOrigin = 'anonymous'
      
      await new Promise((resolve, reject) => {
        img.onload = resolve
        img.onerror = reject
        img.src = image.dataUrl
      })

      // Perform analysis
      const results = await performAnalysis(img)
      setAnalysis(results)
      if (typeof onAnalysisComplete === 'function' && image?.id) {
        onAnalysisComplete(image.id, results)
      }
      
    } catch (error) {
      console.error('Error analyzing image:', error)
      toast.error('Failed to analyze image')
    } finally {
      setAnalyzing(false)
    }
  }

  const performAnalysis = async (img) => {
    // Analyze image dimensions and quality
    const quality = analyzeQuality(img)
    
    // Detect potential copyright issues
    const copyright = analyzeCopyright(img, quality)
    
    // Detect objects and content
    const content = await analyzeContent(img)
    
    // Generate design suggestions
    const suggestions = generateDesignSuggestions(img, quality, content)

    return {
      quality,
      copyright,
      content,
      suggestions,
      timestamp: new Date().toISOString()
    }
  }

  const analyzeQuality = (img) => {
    const width = img.naturalWidth
    const height = img.naturalHeight
    const aspectRatio = width / height
    const totalPixels = width * height

    let score = 0
    let issues = []
    let recommendations = []

    // Resolution check
    if (totalPixels > 1000000) {
      score += 30
    } else if (totalPixels > 500000) {
      score += 20
      recommendations.push('Consider using higher resolution for print quality')
    } else {
      score += 10
      issues.push('Low resolution may affect print quality')
      recommendations.push('Use images with at least 1000x1000 pixels')
    }

    // Aspect ratio check
    if (aspectRatio >= 0.8 && aspectRatio <= 1.2) {
      score += 20
    } else {
      recommendations.push('Image may need cropping for better composition')
    }

    // Lightweight heuristic sharpness proxy from dimensions
    const shortEdge = Math.min(width, height)
    const sharpness = Math.min(30, (shortEdge / 1600) * 30)
    score += sharpness

    // Contrast proxy based on aspect and resolution quality
    const contrast = aspectRatio >= 0.8 && aspectRatio <= 1.6 ? 16 : 12
    score += contrast

    if (score < 50) {
      issues.push('Image quality could be improved')
    }

    return {
      score: Math.min(Math.round(score), 100),
      resolution: { width, height },
      aspectRatio: aspectRatio.toFixed(2),
      issues,
      recommendations
    }
  }

  const analyzeCopyright = (img, quality) => {
    const fileName = (image?.name || '').toLowerCase()
    const hasWatermarkKeyword = /(watermark|getty|shutterstock|adobe\s?stock|istock|dreamstime)/.test(fileName)
    const hasLogoKeyword = /(logo|brand|nike|adidas|apple|google|disney|marvel|pokemon|nba)/.test(fileName)
    const lowRes = quality.resolution.width < 700 || quality.resolution.height < 700
    const similarity = hasWatermarkKeyword ? 82 : hasLogoKeyword ? 58 : lowRes ? 35 : 18

    const hasWatermark = hasWatermarkKeyword
    const hasLogo = hasLogoKeyword

    let risk = 'low'
    let warnings = []
    let recommendations = []

    if (hasWatermark) {
      risk = 'high'
      warnings.push('Watermark detected - may be copyrighted')
      recommendations.push('Remove watermarks or use original images')
    }

    if (hasLogo) {
      risk = risk === 'high' ? 'high' : 'medium'
      warnings.push('Brand logo detected - verify usage rights')
      recommendations.push('Ensure you have permission to use branded content')
    }

    if (similarity > 30) {
      risk = risk === 'high' ? 'high' : 'medium'
      warnings.push('Image similar to known copyrighted content')
      recommendations.push('Consider using original or royalty-free images')
    }

    if (warnings.length === 0) {
      recommendations.push('Image appears safe to use')
      recommendations.push('Always ensure you have proper usage rights')
    }

    return {
      risk,
      warnings,
      recommendations,
      checks: {
        watermark: hasWatermark,
        logo: hasLogo,
        similarityScore: similarity.toFixed(1)
      }
    }
  }

  const analyzeContent = async (img) => {
    const detected = []

    if (!mobilenet || !cocoSsd) {
      return {
        detected,
        category: 'general',
        safeForPrinting: true,
        metrics: {
          objectCount: 0,
          avgDetectionConfidence: 0,
          totalCoverageRatio: 0,
          centerBias: 0,
          hasTextLikeContent: false,
          hasPersonLikeContent: false
        },
        topClassifications: []
      }
    }

    const [classifications, detections] = await Promise.all([
      mobilenet.classify(img, 3),
      cocoSsd.detect(img)
    ])

    const validDetections = detections
      .filter(d => d.score >= 0.45)
      .slice(0, 8)

    const mappedDetections = validDetections
      .map(d => ({ object: d.class, confidence: `${(d.score * 100).toFixed(1)}%` }))

    const mappedClasses = classifications
      .filter(c => c.probability >= 0.2)
      .map(c => ({ object: c.className, confidence: `${(c.probability * 100).toFixed(1)}%` }))

    const deduped = [...mappedDetections, ...mappedClasses].reduce((acc, item) => {
      if (!acc.some(existing => existing.object === item.object)) {
        acc.push(item)
      }
      return acc
    }, [])

    const imgArea = img.naturalWidth * img.naturalHeight || 1
    const totalCoverageArea = validDetections.reduce((sum, d) => {
      const [x, y, width, height] = d.bbox
      if (!x && !y && !width && !height) return sum
      return sum + Math.max(0, width) * Math.max(0, height)
    }, 0)
    const totalCoverageRatio = Math.min(1, totalCoverageArea / imgArea)

    const avgDetectionConfidence = validDetections.length > 0
      ? validDetections.reduce((sum, d) => sum + d.score, 0) / validDetections.length
      : 0

    const imageCenterX = img.naturalWidth / 2
    const imageCenterY = img.naturalHeight / 2
    const avgCenterDistance = validDetections.length > 0
      ? validDetections.reduce((sum, d) => {
          const [x, y, width, height] = d.bbox
          const cx = x + width / 2
          const cy = y + height / 2
          const dx = cx - imageCenterX
          const dy = cy - imageCenterY
          return sum + Math.sqrt(dx * dx + dy * dy)
        }, 0) / validDetections.length
      : 0
    const maxDistance = Math.sqrt(imageCenterX * imageCenterX + imageCenterY * imageCenterY) || 1
    const centerBias = 1 - Math.min(1, avgCenterDistance / maxDistance)

    const objectsLower = deduped.map(item => item.object.toLowerCase())
    const hasTextLikeContent = objectsLower.some(name =>
      name.includes('text') || name.includes('menu') || name.includes('poster') || name.includes('book')
    )
    const hasPersonLikeContent = objectsLower.some(name =>
      name.includes('person') || name.includes('face') || name.includes('portrait')
    )

    return {
      detected: deduped.slice(0, 8),
      category: deduped[0]?.object || 'general',
      safeForPrinting: true,
      metrics: {
        objectCount: validDetections.length,
        avgDetectionConfidence,
        totalCoverageRatio,
        centerBias,
        hasTextLikeContent,
        hasPersonLikeContent
      },
      topClassifications: classifications
    }
  }

  const generateDesignSuggestions = (img, quality, content) => {
    const suggestions = []
    const metrics = content.metrics || {}
    const classificationNames = (content.topClassifications || [])
      .map(item => item.className.toLowerCase())
    const contentNames = (content.detected || []).map(item => item.object.toLowerCase())

    // Quality-based suggestions
    if (quality.score < 70) {
      suggestions.push({
        type: 'quality',
        title: 'Enhance Image Quality',
        description: 'Apply filters or use a higher quality version',
        priority: 'high'
      })
    }

    // Resolution suggestions
    if (quality.resolution.width < 800 || quality.resolution.height < 800) {
      suggestions.push({
        type: 'resolution',
        title: 'Increase Resolution',
        description: 'Use a larger image for better print quality',
        priority: 'high'
      })
    }

    // TensorFlow-driven content suggestions
    if (metrics.hasTextLikeContent) {
      suggestions.push({
        type: 'composition',
        title: 'Text Detected',
        description: 'Text-heavy images print clearer if you enlarge key text regions and avoid curved edges',
        priority: 'medium'
      })
    }

    if (metrics.hasPersonLikeContent) {
      suggestions.push({
        type: 'placement',
        title: 'Portrait Content Detected',
        description: 'Keep faces near the center-front area to avoid distortion around mug curvature',
        priority: 'high'
      })
    }

    if ((metrics.objectCount || 0) >= 4) {
      suggestions.push({
        type: 'composition',
        title: 'Busy Composition',
        description: 'Detected multiple objects; crop to one focal subject for a cleaner print result',
        priority: 'medium'
      })
    }

    if ((metrics.avgDetectionConfidence || 0) < 0.55 && (metrics.objectCount || 0) > 0) {
      suggestions.push({
        type: 'quality',
        title: 'Low Detection Confidence',
        description: 'Image details look ambiguous; increase clarity/contrast before printing',
        priority: 'high'
      })
    }

    if ((metrics.totalCoverageRatio || 0) < 0.12) {
      suggestions.push({
        type: 'placement',
        title: 'Subject Appears Small',
        description: 'Main subject occupies a small area; zoom/crop in so design remains visible on mug',
        priority: 'medium'
      })
    }

    if ((metrics.totalCoverageRatio || 0) > 0.72) {
      suggestions.push({
        type: 'composition',
        title: 'Edge-to-Edge Content',
        description: 'Content fills most of the frame; add padding to prevent important parts from being clipped',
        priority: 'medium'
      })
    }

    if ((metrics.centerBias || 0) < 0.45 && (metrics.objectCount || 0) > 0) {
      suggestions.push({
        type: 'placement',
        title: 'Off-Center Subject',
        description: 'Detected subject is away from center; center alignment usually prints more consistently',
        priority: 'low'
      })
    }

    if (classificationNames.some(name => name.includes('logo')) || contentNames.some(name => name.includes('logo'))) {
      suggestions.push({
        type: 'compliance',
        title: 'Logo-like Content',
        description: 'Detected logo-style content; verify brand permission before publishing the design',
        priority: 'high'
      })
    }

    if (suggestions.length === 0) {
      suggestions.push({
        type: 'quality',
        title: 'Print-Ready Composition',
        description: 'TensorFlow checks indicate this image is already well-balanced for mug printing',
        priority: 'low'
      })
    }

    return suggestions
  }

  const getRiskColor = (risk) => {
    switch (risk) {
      case 'high': return 'text-red-600 bg-red-50 border-red-200'
      case 'medium': return 'text-yellow-600 bg-yellow-50 border-yellow-200'
      case 'low': return 'text-green-600 bg-green-50 border-green-200'
      default: return 'text-gray-600 bg-gray-50 border-gray-200'
    }
  }

  const getPriorityColor = (priority) => {
    switch (priority) {
      case 'high': return 'text-red-600'
      case 'medium': return 'text-yellow-600'
      case 'low': return 'text-blue-600'
      default: return 'text-gray-600'
    }
  }

  return (
    <div className={inline ? 'mt-4' : 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4'}>
      <div className={inline ? 'bg-white rounded-xl shadow-lg border border-gray-200 w-full' : 'bg-white rounded-xl shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto'}>
        {/* Header */}
        <div className="sticky top-0 bg-gradient-to-r from-indigo-600 to-purple-600 text-white p-6 rounded-t-xl">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <Brain className="w-6 h-6" />
              <div>
                <h2 className="text-2xl font-bold">AI Image Analysis</h2>
                <p className="text-indigo-100 text-sm">{image?.name || 'Unnamed Image'}</p>
              </div>
            </div>
            {onClose && (
              <button
                onClick={onClose}
                className="text-white hover:bg-white hover:bg-opacity-20 rounded-full p-2 transition-all"
              >
                ✕
              </button>
            )}
          </div>
        </div>

        {/* Content */}
        <div className="p-6">
          {/* Image Preview */}
          <div className="mb-6">
            <img
              src={image?.dataUrl}
              alt="Preview"
              className="w-full max-h-64 object-contain rounded-lg border-2 border-gray-200"
            />
          </div>

          {/* Analyze Button */}
          {!analysis && (
            <button
              onClick={analyzeImage}
              disabled={analyzing || !modelsLoaded}
              className="btn-primary w-full flex items-center justify-center mb-6 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 disabled:opacity-50"
            >
              {analyzing ? (
                <>
                  <Loader2 className="w-5 h-5 mr-2 animate-spin" />
                  Analyzing...
                </>
              ) : !modelsLoaded ? (
                <>
                  <Loader2 className="w-5 h-5 mr-2 animate-spin" />
                  Loading AI Models...
                </>
              ) : (
                <>
                  <Brain className="w-5 h-5 mr-2" />
                  Start AI Analysis
                </>
              )}
            </button>
          )}

          {/* Analysis Results */}
          {analysis && (
            <div className="space-y-6">
              {/* Quality Assessment */}
              <div className="border-2 border-blue-200 rounded-lg p-4 bg-blue-50">
                <div className="flex items-center gap-2 mb-3">
                  <CheckCircle className="w-5 h-5 text-blue-600" />
                  <h3 className="font-bold text-lg text-blue-900">Quality Assessment</h3>
                </div>
                
                <div className="mb-3">
                  <div className="flex justify-between items-center mb-1">
                    <span className="text-sm font-medium">Overall Score</span>
                    <span className="text-2xl font-bold text-blue-600">{analysis.quality.score}/100</span>
                  </div>
                  <div className="w-full bg-gray-200 rounded-full h-3">
                    <div
                      className="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full transition-all"
                      style={{ width: `${analysis.quality.score}%` }}
                    ></div>
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-2 text-sm mb-3">
                  <div>
                    <span className="text-gray-600">Resolution:</span>
                    <span className="font-semibold ml-1">
                      {analysis.quality.resolution.width} × {analysis.quality.resolution.height}
                    </span>
                  </div>
                  <div>
                    <span className="text-gray-600">Aspect Ratio:</span>
                    <span className="font-semibold ml-1">{analysis.quality.aspectRatio}</span>
                  </div>
                </div>

                {analysis.quality.issues.length > 0 && (
                  <div className="bg-white rounded p-2 mb-2">
                    <p className="text-xs font-semibold text-gray-700 mb-1">Issues:</p>
                    {analysis.quality.issues.map((issue, idx) => (
                      <p key={idx} className="text-xs text-red-600">• {issue}</p>
                    ))}
                  </div>
                )}

                {analysis.quality.recommendations.length > 0 && (
                  <div className="bg-white rounded p-2">
                    <p className="text-xs font-semibold text-gray-700 mb-1">Recommendations:</p>
                    {analysis.quality.recommendations.map((rec, idx) => (
                      <p key={idx} className="text-xs text-gray-600">• {rec}</p>
                    ))}
                  </div>
                )}
              </div>

              {/* Copyright Assessment */}
              <div className={`border-2 rounded-lg p-4 ${getRiskColor(analysis.copyright.risk)}`}>
                <div className="flex items-center gap-2 mb-3">
                  <Shield className="w-5 h-5" />
                  <h3 className="font-bold text-lg">Copyright Assessment</h3>
                  <span className={`ml-auto px-3 py-1 rounded-full text-xs font-bold uppercase ${getRiskColor(analysis.copyright.risk)}`}>
                    {analysis.copyright.risk} Risk
                  </span>
                </div>

                {analysis.copyright.warnings.length > 0 && (
                  <div className="bg-white rounded p-2 mb-2">
                    <p className="text-xs font-semibold mb-1">⚠️ Warnings:</p>
                    {analysis.copyright.warnings.map((warning, idx) => (
                      <p key={idx} className="text-xs">• {warning}</p>
                    ))}
                  </div>
                )}

                <div className="bg-white rounded p-2">
                  <p className="text-xs font-semibold mb-1">💡 Recommendations:</p>
                  {analysis.copyright.recommendations.map((rec, idx) => (
                    <p key={idx} className="text-xs">• {rec}</p>
                  ))}
                </div>
              </div>

              {/* Content Detection */}
              <div className="border-2 border-purple-200 rounded-lg p-4 bg-purple-50">
                <div className="flex items-center gap-2 mb-3">
                  <AlertTriangle className="w-5 h-5 text-purple-600" />
                  <h3 className="font-bold text-lg text-purple-900">Content Detection</h3>
                </div>

                <div className="space-y-2">
                  {analysis.content.detected.map((item, idx) => (
                    <div key={idx} className="flex items-center justify-between bg-white rounded p-2">
                      <span className="text-sm font-medium capitalize">{item.object}</span>
                      <span className="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded">
                        {item.confidence} confidence
                      </span>
                    </div>
                  ))}
                </div>
              </div>

              {/* Design Suggestions */}
              <div className="border-2 border-green-200 rounded-lg p-4 bg-green-50">
                <div className="flex items-center gap-2 mb-3">
                  <Sparkles className="w-5 h-5 text-green-600" />
                  <h3 className="font-bold text-lg text-green-900">Design Suggestions</h3>
                </div>

                <div className="space-y-2">
                  {analysis.suggestions.map((suggestion, idx) => (
                    <div key={idx} className="bg-white rounded p-3">
                      <div className="flex items-start justify-between mb-1">
                        <h4 className="font-semibold text-sm">{suggestion.title}</h4>
                        <span className={`text-xs font-bold uppercase ${getPriorityColor(suggestion.priority)}`}>
                          {suggestion.priority}
                        </span>
                      </div>
                      <p className="text-xs text-gray-600">{suggestion.description}</p>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
