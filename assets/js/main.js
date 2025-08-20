// Custom JavaScript for Alkashef.net

// Document Ready Function
document.addEventListener('DOMContentLoaded', function () {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function () {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function (alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Custom file input label
    document.querySelectorAll('.custom-file-input').forEach(function (input) {
        input.addEventListener('change', function (e) {
            var fileName = this.files[0].name;
            var nextSibling = this.nextElementSibling;
            nextSibling.innerText = fileName;
        });
    });

    // Content filter functionality
    var filterForm = document.getElementById('content-filter-form');
    if (filterForm) {
        filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            applyFilters();
        });

        document.getElementById('reset-filters').addEventListener('click', function () {
            resetFilters();
        });
    }

    // Permission checkboxes in admin
    var permissionToggle = document.getElementById('toggle-all-permissions');
    if (permissionToggle) {
        permissionToggle.addEventListener('change', function () {
            var isChecked = this.checked;
            document.querySelectorAll('.permission-checkbox').forEach(function (checkbox) {
                checkbox.checked = isChecked;
            });
        });
    }

    // Comment form validation
    var commentForm = document.getElementById('comment-form');
    if (commentForm) {
        commentForm.addEventListener('submit', function (e) {
            var commentText = document.getElementById('comment').value.trim();
            if (commentText === '') {
                e.preventDefault();
                alert('الرجاء كتابة تعليق قبل الإرسال.');
            }
        });
    }

    // Download counter
    var downloadButtons = document.querySelectorAll('.download-counter');
    downloadButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var contentId = this.getAttribute('data-content-id');
            incrementDownloadCount(contentId);
        });
    });

    // Live Search Implementation
    var liveSearchInput = document.getElementById('live-search-input');
    var searchResults = document.getElementById('search-results');
    var searchTimeout;

    // Function to handle live search
    function setupLiveSearch(inputElement, resultsElement) {
        if (!inputElement || !resultsElement) return;

        inputElement.addEventListener('focus', function () {
            if (this.value.trim().length >= 2) {
                showSearchResults(this.value.trim(), resultsElement);
            }
        });

        inputElement.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            if (this.value.trim().length >= 2) {
                searchTimeout = setTimeout(() => {
                    showSearchResults(this.value.trim(), resultsElement);
                }, 300);
            } else {
                resultsElement.classList.add('d-none');
                resultsElement.innerHTML = '';
            }
        });

        // Hide search results when clicking outside
        document.addEventListener('click', function (e) {
            if (!inputElement.contains(e.target) && !resultsElement.contains(e.target)) {
                resultsElement.classList.add('d-none');
            }
        });
    }

    // Function to fetch and display search results
    function showSearchResults(query, resultsElement) {
        fetch(`${BASE_URL}includes/live_search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderSearchResults(data, resultsElement);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }

    // Function to render search results
    function renderSearchResults(data, resultsElement) {
        resultsElement.innerHTML = '';

        if (data.total === 0) {
            resultsElement.innerHTML = `
                <div class="p-3 text-center">
                    <p class="mb-0">لم يتم العثور على نتائج لـ "${data.search_query}"</p>
                </div>
            `;
        } else {
            // Create results list
            const resultsList = document.createElement('div');
            resultsList.className = 'list-group list-group-flush';

            data.results.forEach(item => {
                const resultItem = document.createElement('a');
                resultItem.href = `${BASE_URL}content.php?id=${item.id}`;
                resultItem.className = 'list-group-item list-group-item-action p-2';

                resultItem.innerHTML = `
                    <div class="d-flex">
                        <img src="${item.thumbnail}" alt="${item.title}" class="me-2" style="width: 50px; height: 50px; object-fit: cover;">
                        <div>
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">${item.title}</h6>
                                <span class="badge bg-primary ms-1">${item.content_type_name}</span>
                            </div>
                            <small class="text-muted d-block">${item.description}</small>
                        </div>
                    </div>
                `;

                resultsList.appendChild(resultItem);
            });

            resultsElement.appendChild(resultsList);

            // Add "View all results" link if there are more results
            if (data.more_results) {
                const viewAllLink = document.createElement('a');
                viewAllLink.href = `${BASE_URL}search.php?q=${encodeURIComponent(data.search_query)}`;
                viewAllLink.className = 'list-group-item list-group-item-action text-center bg-light';
                viewAllLink.innerHTML = `عرض كل النتائج (${data.total}+)`;
                resultsElement.appendChild(viewAllLink);
            }
        }

        resultsElement.classList.remove('d-none');
    }

    // Setup live search
    setupLiveSearch(liveSearchInput, searchResults);

    // Search form validation
    var searchForms = document.querySelectorAll('form[action*="search.php"]');
    searchForms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var searchInput = this.querySelector('input[name="q"]');
            if (searchInput.value.trim() === '') {
                e.preventDefault();
                searchInput.focus();
            }
        });
    });

    // Category selection in content form
    var contentTypeSelect = document.getElementById('content_type_id');
    if (contentTypeSelect) {
        contentTypeSelect.addEventListener('change', function () {
            loadCategories(this.value);
        });

        // Load categories on page load if content type is selected
        if (contentTypeSelect.value) {
            loadCategories(contentTypeSelect.value);
        }
    }
});

// Function to apply content filters
function applyFilters() {
    var form = document.getElementById('content-filter-form');
    var formData = new FormData(form);
    var queryString = new URLSearchParams(formData).toString();
    window.location.href = form.getAttribute('action') + '?' + queryString;
}

// Function to reset content filters
function resetFilters() {
    var form = document.getElementById('content-filter-form');
    form.reset();
    window.location.href = form.getAttribute('action');
}

// Function to increment download count
function incrementDownloadCount(contentId) {
    fetch('includes/ajax_handlers.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=increment_download&content_id=' + contentId
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                var countElement = document.getElementById('download-count-' + contentId);
                if (countElement) {
                    countElement.textContent = data.new_count;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Function to load categories based on content type
function loadCategories(contentTypeId) {
    if (!contentTypeId) return;

    fetch('includes/ajax_handlers.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_categories&content_type_id=' + contentTypeId
    })
        .then(response => response.json())
        .then(data => {
            var categorySelect = document.getElementById('category_id');
            categorySelect.innerHTML = '';

            if (data.categories && data.categories.length > 0) {
                data.categories.forEach(function (category) {
                    var option = document.createElement('option');
                    option.value = category.id;
                    option.textContent = category.name;
                    categorySelect.appendChild(option);
                });
                categorySelect.disabled = false;
            } else {
                var option = document.createElement('option');
                option.value = '';
                option.textContent = 'لا توجد تصنيفات';
                categorySelect.appendChild(option);
                categorySelect.disabled = true;
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Function to confirm delete actions
function confirmDelete(message) {
    return confirm(message || 'هل أنت متأكد من رغبتك في الحذف؟');
}

// Function to preview image before upload
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();

        reader.onload = function (e) {
            document.getElementById(previewId).src = e.target.result;
            document.getElementById(previewId).style.display = 'block';
        }

        reader.readAsDataURL(input.files[0]);
    }
}