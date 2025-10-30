/**
 * Utility functions that can be extracted to a separate file
 * These functions are pure or don't depend on the main checkout wizard's state
 */

/**
 * Validate email format
 * 
 * @param {string} email - The email address to validate
 * @return {boolean} Whether the email is valid
 */
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Format price with dollar sign and two decimal places
 * 
 * @param {number} price - The price to format
 * @return {string} Formatted price string
 */
function formatPrice(price) {
    return '$' + parseFloat(price).toFixed(2);
}

/**
 * Calculate extra seats cost
 * 
 * @param {number} selectedSeats - Number of selected seats
 * @param {number} baseSeats - Base number of seats (default 36)
 * @param {number} pricePerSeat - Price per extra seat (default 1)
 * @return {number} Extra seats cost
 */
function calculateExtraSeatsPrice(selectedSeats, baseSeats = 36, pricePerSeat = 1) {
    const extraSeats = Math.max(0, selectedSeats - baseSeats);
    return extraSeats * pricePerSeat;
}

/**
 * Calculate supply pack total cost
 * 
 * @param {Array} supplyPackArray - Array of supply pack selections ('1' or '0')
 * @param {number} pricePerPack - Price per supply pack (default 50)
 * @param {boolean} isLoggedIn - Whether user is logged in
 * @return {number} Total supply pack cost
 */
function calculateSupplyPacksPrice(supplyPackArray, pricePerPack = 50, isLoggedIn = false) {
    if (!supplyPackArray || !supplyPackArray.length) return 0;
    
    let total = 0;
    const startIndex = isLoggedIn ? 0 : 1; // For new users, first classroom pack is included
    
    for (let i = startIndex; i < supplyPackArray.length; i++) {
        if (supplyPackArray[i] === '1') {
            total += pricePerPack;
        }
    }
    
    return total;
}

/**
 * Calculate supply books total cost
 * 
 * @param {Array} supplyBooksArray - Array of supply books selections ('1' or '0')
 * @param {number} pricePerBook - Price per supply books (default 60)
 * @param {boolean} isLoggedIn - Whether user is logged in
 * @return {number} Total supply books cost
 */
function calculateSupplyBooksPrice(supplyBooksArray, pricePerBook = 60, isLoggedIn = false) {
    if (!supplyBooksArray || !supplyBooksArray.length) return 0;
    
    let total = 0;
    const startIndex = isLoggedIn ? 0 : 1; // For new users, first classroom books are included
    
    for (let i = startIndex; i < supplyBooksArray.length; i++) {
        if (supplyBooksArray[i] === '1') {
            total += pricePerBook;
        }
    }
    
    return total;
}

/**
 * Calculate base classroom pricing
 * 
 * @param {number} classroomCount - Number of classrooms
 * @param {boolean} isLoggedIn - Whether user is logged in
 * @param {number} programPrice - Base program price (default 100)
 * @param {number} additionalClassroomPrice - Price per additional classroom (default 20)
 * @return {number} Base classroom cost
 */
function calculateBaseClassroomPrice(classroomCount, isLoggedIn = false, programPrice = 100, additionalClassroomPrice = 20) {
    if (isLoggedIn) {
        // For logged-in users, all classrooms are charged at additional classroom price
        return classroomCount * additionalClassroomPrice;
    } else {
        // For new users, first classroom is included in the program price
        const additionalClassrooms = Math.max(0, classroomCount - 1);
        return programPrice + (additionalClassrooms * additionalClassroomPrice);
    }
}

/**
 * Calculate total pricing for checkout
 * 
 * @param {Object} pricingData - Object containing all pricing information
 * @return {number} Total calculated price
 */
function calculateTotalPrice(pricingData) {
    const {
        classroomCount = 0,
        studentsArray = [],
        supplyPackArray = [],
        supplyBooksArray = [],
        isLoggedIn = false,
        programPrice = 100,
        additionalClassroomPrice = 20,
        supplyPackPrice = 50,
        supplyBooksPrice = 60,
        extraSeatPrice = 1,
        baseSeats = 36
    } = pricingData;

    // Calculate base classroom price
    let totalPrice = calculateBaseClassroomPrice(classroomCount, isLoggedIn, programPrice, additionalClassroomPrice);

    // Calculate extra seats for all classrooms
    if (studentsArray && studentsArray.length) {
        for (let i = 0; i < studentsArray.length; i++) {
            const extraSeats = calculateExtraSeatsPrice(parseInt(studentsArray[i]), baseSeats, extraSeatPrice);
            totalPrice += extraSeats;
        }
    }

    // Calculate supply packs cost
    totalPrice += calculateSupplyPacksPrice(supplyPackArray, supplyPackPrice, isLoggedIn);

    // Calculate supply books cost
    totalPrice += calculateSupplyBooksPrice(supplyBooksArray, supplyBooksPrice, isLoggedIn);

    return totalPrice;
}

/**
 * Debounce function to limit how often a function can be called
 * 
 * @param {Function} func - Function to debounce
 * @param {number} wait - Wait time in milliseconds
 * @param {boolean} immediate - Whether to call function immediately
 * @return {Function} Debounced function
 */
function debounce(func, wait, immediate = false) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            timeout = null;
            if (!immediate) func.apply(this, args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func.apply(this, args);
    };
}

/**
 * Generate a unique ID for form elements
 * 
 * @param {string} prefix - Prefix for the ID
 * @param {number} index - Index number
 * @return {string} Generated ID
 */
function generateUniqueId(prefix, index) {
    return `${prefix}-${index}`;
}

/**
 * Sanitize HTML content to prevent XSS
 * 
 * @param {string} str - String to sanitize
 * @return {string} Sanitized string
 */
function sanitizeHtml(str) {
    const temp = document.createElement('div');
    temp.textContent = str;
    return temp.innerHTML;
}

/**
 * Validate student count for classroom
 * 
 * @param {number} studentCount - Number of students
 * @param {number} minStudents - Minimum required students (default 36)
 * @return {Object} Validation result with isValid and message
 */
function validateStudentCount(studentCount, minStudents = 36) {
    const count = parseInt(studentCount);
    
    if (isNaN(count) || count < minStudents) {
        return {
            isValid: false,
            message: `Each classroom must have at least ${minStudents} students.`
        };
    }
    
    return {
        isValid: true,
        message: ''
    };
}

/**
 * Generate classroom HTML template
 * 
 * @param {number} index - Classroom index
 * @param {Object} options - Configuration options
 * @return {string} HTML template string
 */
function generateClassroomTemplate(index, options = {}) {
    const {
        showProgramSelector = false,
        programSelectorHtml = '',
        baseStudents = 36,
        supplyPackPrice = 50,
        supplyBooksPrice = 60
    } = options;

    return `
        <div class="bzw-classroom-item" data-classroom-index="${index}">
            <div class="bzw-form-group">
                ${showProgramSelector ? programSelectorHtml : ''}
                <div class="bzw-classroom-header">
                    <label for="bzw-classroom-${index}">Classroom Name *</label>
                    <button type="button" class="bzw-remove-classroom" title="Remove this classroom">×</button>
                </div>
                <input type="text" id="bzw-classroom-${index}" name="classroom[]" required>
                <div class="bzw-classroom-options">
                    <input type="number" class="bzw-students-count" name="students[]" value="${baseStudents}" min="${baseStudents}" data-base="${baseStudents}">
                    <span class="bzw-price-note">($1 per additional student)</span>
                    <div class="bzw-supply-option">
                        <input type="checkbox" id="bzw-supply-${index}" class="bzw-supply-checkbox" name="supply_checkbox[]">
                        <label for="bzw-supply-${index}">Add Supply Pack ($${supplyPackPrice})</label>
                        <input type="hidden" name="supply_pack[]" value="0" class="bzw-supply-pack-input">
                    </div>
                    <div class="bzw-supply-books-option">
                        <input type="checkbox" id="bzw-supply-books-${index}" class="bzw-supply-books-checkbox" name="supply_books_checkbox[]">
                        <label for="bzw-supply-books-${index}">Add Workbooks ($${supplyBooksPrice})</label>
                        <input type="hidden" name="supply_books[]" value="0" class="bzw-supply-books-input">
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Export functions if using modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        isValidEmail,
        formatPrice,
        calculateExtraSeatsPrice,
        calculateSupplyPacksPrice,
        calculateSupplyBooksPrice,
        calculateBaseClassroomPrice,
        calculateTotalPrice,
        debounce,
        generateUniqueId,
        sanitizeHtml,
        validateStudentCount,
        generateClassroomTemplate
    };
}