/**
 * FreelanceHub — Client-side JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initRegisterForm();
    initFormValidation();
    initJobSearch();
    initStarRating();
});

/* ===== Mobile Navigation ===== */
function initMobileNav() {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('mainNav');

    if (!toggle || !nav) return;

    toggle.addEventListener('click', function () {
        nav.classList.toggle('open');
    });

    document.addEventListener('click', function (e) {
        if (!toggle.contains(e.target) && !nav.contains(e.target)) {
            nav.classList.remove('open');
        }
    });
}

/* ===== Register — Show/Hide Freelancer Fields ===== */
function initRegisterForm() {
    const roleSelect = document.getElementById('role');
    const freelancerFields = document.getElementById('freelancerFields');

    if (!roleSelect || !freelancerFields) return;

    function toggleFreelancerFields() {
        const isFreelancer = roleSelect.value === 'freelancer';
        freelancerFields.style.display = isFreelancer ? '' : 'none';

        const bioField = document.getElementById('bio');
        const skillsField = document.getElementById('skills');

        if (bioField) bioField.required = isFreelancer;
        if (skillsField) skillsField.required = isFreelancer;
    }

    roleSelect.addEventListener('change', toggleFreelancerFields);
    toggleFreelancerFields();
}

/* ===== Generic Form Validation ===== */
function initFormValidation() {
    const forms = document.querySelectorAll('form[novalidate]');

    forms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            let valid = true;

            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(function (field) {
                const group = field.closest('.form-group');
                clearFieldError(field);

                if (field.type === 'radio') {
                    const name = field.name;
                    const checked = form.querySelector('input[name="' + name + '"]:checked');
                    if (!checked) {
                        valid = false;
                        if (group) group.classList.add('has-error');
                    }
                    return;
                }

                if (!field.value.trim()) {
                    valid = false;
                    if (group) {
                        group.classList.add('has-error');
                        showFieldError(field, 'This field is required.');
                    }
                } else if (field.type === 'email' && !isValidEmail(field.value)) {
                    valid = false;
                    if (group) {
                        group.classList.add('has-error');
                        showFieldError(field, 'Please enter a valid email address.');
                    }
                } else if (field.id === 'confirm_password') {
                    const password = form.querySelector('#password');
                    if (password && field.value !== password.value) {
                        valid = false;
                        if (group) {
                            group.classList.add('has-error');
                            showFieldError(field, 'Passwords do not match.');
                        }
                    }
                } else if (field.type === 'number' && parseFloat(field.value) <= 0) {
                    valid = false;
                    if (group) {
                        group.classList.add('has-error');
                        showFieldError(field, 'Please enter a valid amount.');
                    }
                }
            });

            if (!valid) {
                e.preventDefault();
            }
        });

        form.querySelectorAll('input, select, textarea').forEach(function (field) {
            field.addEventListener('input', function () {
                const group = field.closest('.form-group');
                if (group) group.classList.remove('has-error');
                clearFieldError(field);
            });
        });
    });
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function showFieldError(field, message) {
    const group = field.closest('.form-group');
    if (!group) return;

    let errorEl = group.querySelector('.js-error-msg');
    if (!errorEl) {
        errorEl = document.createElement('span');
        errorEl.className = 'error-msg js-error-msg';
        group.appendChild(errorEl);
    }
    errorEl.textContent = message;
}

function clearFieldError(field) {
    const group = field.closest('.form-group');
    if (!group) return;
    const errorEl = group.querySelector('.js-error-msg');
    if (errorEl) errorEl.remove();
}

/* ===== Browse Jobs — Search & Filter ===== */
function initJobSearch() {
    const searchInput = document.getElementById('jobSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const jobsGrid = document.getElementById('jobsGrid');
    const noResults = document.getElementById('noResults');

    if (!searchInput || !jobsGrid) return;

    function filterJobs() {
        const query = searchInput.value.toLowerCase().trim();
        const category = categoryFilter ? categoryFilter.value : '';
        const cards = jobsGrid.querySelectorAll('.job-card');
        let visibleCount = 0;

        cards.forEach(function (card) {
            const title = card.dataset.title || '';
            const description = card.dataset.description || '';
            const cardCategory = card.dataset.category || '';

            const matchesSearch = !query || title.includes(query) || description.includes(query);
            const matchesCategory = !category || cardCategory === category;

            if (matchesSearch && matchesCategory) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        if (noResults) {
            noResults.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterJobs);
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterJobs);
    }
}

/* ===== Star Rating Highlight ===== */
function initStarRating() {
    const starRatings = document.querySelectorAll('.star-rating');

    starRatings.forEach(function (rating) {
        const labels = rating.querySelectorAll('.star-label');

        labels.forEach(function (label) {
            label.addEventListener('mouseenter', function () {
                highlightStars(labels, label);
            });
        });

        rating.addEventListener('mouseleave', function () {
            const checked = rating.querySelector('input:checked');
            if (checked) {
                const activeLabel = checked.closest('.star-label');
                highlightStars(labels, activeLabel);
            } else {
                labels.forEach(function (l) {
                    l.querySelector('.star').style.color = '';
                });
            }
        });

        rating.querySelectorAll('input').forEach(function (input) {
            input.addEventListener('change', function () {
                const activeLabel = input.closest('.star-label');
                highlightStars(labels, activeLabel);
            });
        });
    });
}

function highlightStars(labels, activeLabel) {
    let reached = false;
    labels.forEach(function (label) {
        const star = label.querySelector('.star');
        if (label === activeLabel) {
            reached = true;
        }
        star.style.color = reached ? '#F59E0B' : '';
        if (label === activeLabel) {
            reached = false;
        }
    });

    labels.forEach(function (label) {
        const star = label.querySelector('.star');
        const input = label.querySelector('input');
        if (input && input.checked) {
            star.style.color = '#F59E0B';
        }
    });
}
