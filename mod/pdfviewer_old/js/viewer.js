/**
 * JavaScript logic for PDF Viewer Activity Module.
 * Uses PDF.js to render PDF page-by-page with swipe and zoom support.
 *
 * @package    mod_pdfviewer
 * @copyright  2026 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

document.addEventListener('DOMContentLoaded', function() {
    var container = document.getElementById('pdf-viewer-container');
    if (!container) {
        return;
    }

    // Read attributes from container.
    var fileurl = container.getAttribute('data-fileurl');
    var cmid = parseInt(container.getAttribute('data-cmid'), 10);
    var pageNum = parseInt(container.getAttribute('data-lastpage'), 10) || 1;
    var highestPageNum = parseInt(container.getAttribute('data-highestpage'), 10) || 1;
    var workerurl = container.getAttribute('data-workerurl');

    // Worker will be initialized asynchronously via blob to bypass CORS.

    var pdfDoc = null,
        pageRendering = false,
        pageNumPending = null,
        scale = 1.0, // Base multiplier for zoom
        canvas = document.getElementById('pdf-canvas'),
        ctx = canvas.getContext('2d'),
        viewportEl = document.getElementById('pdf-viewport');

    // Elements
    var prevBtn = document.getElementById('pdf-prev-btn');
    var nextBtn = document.getElementById('pdf-next-btn');
    var prevArrow = document.getElementById('pdf-prev-arrow');
    var nextArrow = document.getElementById('pdf-next-arrow');
    var zoomInBtn = document.getElementById('pdf-zoom-in-btn');
    var zoomOutBtn = document.getElementById('pdf-zoom-out-btn');
    var fullscreenBtn = document.getElementById('pdf-fullscreen-btn');
    var currentPageEl = document.getElementById('pdf-current-page');
    var totalPagesEl = document.getElementById('pdf-total-pages');
    var progressBar = document.getElementById('pdf-progress-bar-inner');
    var progressText = document.getElementById('pdf-progress-text');
    var loadingSpinner = document.getElementById('pdf-loading-spinner');

    /**
     * Render the specified page.
     * @param {number} num Page number.
     */
    function renderPage(num) {
        pageRendering = true;
        loadingSpinner.style.display = 'block';

        // Get page
        pdfDoc.getPage(num).then(function(page) {
            // Render at exact native page size (standard scale of 1.25) multiplied by the zoom level.
            var currentScale = 1.25 * scale;
            var viewport = page.getViewport({ scale: currentScale });

            canvas.height = viewport.height;
            canvas.width = viewport.width;

            // Render PDF page into canvas context
            var renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };
            var renderTask = page.render(renderContext);

            // Wait for rendering to finish
            renderTask.promise.then(function() {
                pageRendering = false;
                loadingSpinner.style.display = 'none';

                if (pageNumPending !== null) {
                    // New page rendering is pending
                    renderPage(pageNumPending);
                    pageNumPending = null;
                } else {
                    updateUI();
                }
            }).catch(function(error) {
                console.error('Error rendering page:', error);
                pageRendering = false;
                loadingSpinner.style.display = 'none';
            });
        }).catch(function(error) {
            console.error('Error getting page:', error);
            pageRendering = false;
            loadingSpinner.style.display = 'none';
        });
    }

    /**
     * Queue page rendering.
     * @param {number} num Page number.
     */
    function queueRenderPage(num) {
        if (pageRendering) {
            pageNumPending = num;
        } else {
            renderPage(num);
        }
    }

    /**
     * Updates the buttons status, progress bar and indicators.
     */
    function updateUI() {
        currentPageEl.textContent = pageNum;
        totalPagesEl.textContent = pdfDoc.numPages;

        // Navigation controls state
        var isFirstPage = (pageNum <= 1);
        var isLastPage = (pageNum >= pdfDoc.numPages);

        if (prevBtn) prevBtn.disabled = isFirstPage;
        prevArrow.disabled = isFirstPage;
        
        // Next button changes text/state on the last page.
        if (nextBtn) nextBtn.disabled = isLastPage;
        nextArrow.disabled = isLastPage;

        // Enable zoom and fullscreen now that document is loaded
        zoomInBtn.disabled = false;
        zoomOutBtn.disabled = false;
        fullscreenBtn.disabled = false;

        // Progress calculation
        var progressPercent = Math.round((highestPageNum / pdfDoc.numPages) * 100);
        progressBar.style.width = progressPercent + '%';
        progressBar.setAttribute('aria-valuenow', progressPercent);
        progressText.textContent = progressPercent + '%';
    }

    /**
     * Navigate to the previous page.
     */
    function onPrevPage() {
        if (pageNum <= 1) {
            return;
        }
        pageNum--;
        queueRenderPage(pageNum);
        saveProgress();
    }

    /**
     * Navigate to the next page.
     */
    function onNextPage() {
        if (pageNum >= pdfDoc.numPages) {
            return;
        }
        pageNum++;
        if (pageNum > highestPageNum) {
            highestPageNum = pageNum;
        }
        queueRenderPage(pageNum);
        saveProgress();
    }

    /**
     * Sends progress updates to server.
     */
    function saveProgress() {
        var formData = new FormData();
        formData.append('id', cmid);
        formData.append('lastpage', pageNum);
        formData.append('highestpage', highestPageNum);
        formData.append('totalpages', pdfDoc.numPages);

        fetch('ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            if (!data.success) {
                console.error('Failed to save reading progress:', data.error);
            }
        })
        .catch(function(err) {
            console.error('Error saving reading progress:', err);
        });
    }

    // Zoom Functions
    zoomInBtn.addEventListener('click', function() {
        if (scale >= 2.5) return;
        scale += 0.25;
        queueRenderPage(pageNum);
    });

    zoomOutBtn.addEventListener('click', function() {
        if (scale <= 0.5) return;
        scale -= 0.25;
        queueRenderPage(pageNum);
    });

    // Navigation Listeners
    if (prevBtn) prevBtn.addEventListener('click', onPrevPage);
    if (nextBtn) nextBtn.addEventListener('click', onNextPage);
    prevArrow.addEventListener('click', onPrevPage);
    nextArrow.addEventListener('click', onNextPage);

    // Keyboard Navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowLeft') {
            onPrevPage();
        } else if (e.key === 'ArrowRight') {
            onNextPage();
        }
    });

    // Touch Swipe support for mobile devices
    var touchStartX = 0;
    var touchEndX = 0;

    viewportEl.addEventListener('touchstart', function(e) {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });

    viewportEl.addEventListener('touchend', function(e) {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
    }, { passive: true });

    function handleSwipe() {
        var swipeDistance = touchEndX - touchStartX;
        if (swipeDistance > 60) {
            // Swipe right -> previous page
            onPrevPage();
        } else if (swipeDistance < -60) {
            // Swipe left -> next page
            onNextPage();
        }
    }

    // Fullscreen support
    fullscreenBtn.addEventListener('click', function() {
        if (!document.fullscreenElement) {
            container.requestFullscreen().catch(function(err) {
                console.error('Error attempting to enable fullscreen:', err);
            });
        } else {
            document.exitFullscreen();
        }
    });

    document.addEventListener('fullscreenchange', function() {
        var icon = fullscreenBtn.querySelector('i');
        if (document.fullscreenElement) {
            icon.className = 'fa fa-compress';
        } else {
            icon.className = 'fa fa-expand';
        }
        // Force redraw on fullscreen dimensions change
        setTimeout(function() {
            renderPage(pageNum);
        }, 150);
    });

    // Window Resize redraw with debounce
    var resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            if (pdfDoc) {
                renderPage(pageNum);
            }
        }, 150);
    });

    // Load Document function
    function initializePDFReader() {
        var loadingTask = pdfjsLib.getDocument({
            url: fileurl,
            withCredentials: true
        });

        loadingTask.promise.then(function(pdfDoc_) {
            pdfDoc = pdfDoc_;
            
            // Ensure starting page number is within bounds
            if (pageNum > pdfDoc.numPages) {
                pageNum = 1;
            }
            if (highestPageNum > pdfDoc.numPages) {
                highestPageNum = pageNum;
            }

            renderPage(pageNum);
        }).catch(function(error) {
            console.error('Error loading PDF document:', error);
            loadingSpinner.style.display = 'none';
            var errorDiv = document.createElement('div');
            errorDiv.className = 'alert alert-danger text-center m-4';
            errorDiv.innerHTML = '<strong>Failed to load PDF file.</strong><br>' + 
                                 'Details: ' + error.message + '<br>' +
                                 '<a href="' + fileurl + '" target="_blank" class="btn btn-sm btn-outline-danger mt-2">Open PDF directly in new tab</a>';
            viewportEl.appendChild(errorDiv);
        });
    }

    // Initialize PDF.js Web Worker with blob fallback to bypass CORS worker script policies.
    try {
        fetch(workerurl)
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('Worker fetch status: ' + response.status);
                }
                return response.blob();
            })
            .then(function(blob) {
                var blobURL = URL.createObjectURL(blob);
                pdfjsLib.GlobalWorkerOptions.workerSrc = blobURL;
                initializePDFReader();
            })
            .catch(function(err) {
                console.warn('Failed to load worker via blob, falling back to direct URL:', err);
                pdfjsLib.GlobalWorkerOptions.workerSrc = workerurl;
                initializePDFReader();
            });
    } catch (e) {
        console.warn('Worker initialization exception, falling back:', e);
        pdfjsLib.GlobalWorkerOptions.workerSrc = workerurl;
        initializePDFReader();
    }
});
