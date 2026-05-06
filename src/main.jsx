import React from 'react'
import ReactDOM from 'react-dom/client'
import Studio from './pages/Studio'
import './index.css'

const mountNode = document.getElementById('mugdesign')
const productKey = mountNode?.dataset?.product || 'mug'

ReactDOM.createRoot(mountNode).render(
  <React.StrictMode>
    <Studio productKey={productKey} />
  </React.StrictMode>,
)