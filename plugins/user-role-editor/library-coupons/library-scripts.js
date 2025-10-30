document.addEventListener('DOMContentLoaded', function () {
    let table = new DataTable('#library-sold-stat-table', {
        searchable: true,
        sortable: true,
        perPageSelect: true,
        perPage: 10,
    });


    let table1 = new DataTable('#sales-overview-table', {
        searchable: true,
        sortable: true,
        perPageSelect: true,
        perPage: 10,
    });

    var popupButton = document.getElementById('popupButton');
    var popup = document.getElementById('customPopup');
    var closeButton = document.getElementsByClassName('custom-popup-close')[0];

    if (popupButton) {
        popupButton.onclick = function () {
            popup.style.display = "block";
        }
    }
    
    if (closeButton) {
        closeButton.onclick = function () {
            popup.style.display = "none";
        }
    }

    window.onclick = function (event) {
        if (event.target == popup) {
            popup.style.display = "none";
        }
    }

    var schoolSelect = document.getElementById('schoolName');
    var spinner = document.getElementById('lib-seller-school-data-spinner');
    var productName = document.getElementById('coupon-product-name');
    var productPrice = document.getElementById('coupon-product-price');
    var successBlock = document.getElementById('coupon-product-success');
    var errorBlock = document.getElementById('coupon-product-error');

    schoolSelect.addEventListener('change', function () {
        var selectedSchool = this.value;
        spinner.style.display = "flex";
        successBlock.style.display = "none";

        fetch(ajaxData.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'action=get_school_data&school=' + encodeURIComponent(selectedSchool) + '&nonce=' + ajaxData.nonce
        })
            .then(response => response.json())
            .then(data => {
                spinner.style.display = "none";
                if (data.success) {
                    productName.innerHTML = data.data.product_name;
                    productPrice.innerHTML = data.data.product_price;
                    successBlock.style.display = "flex";
                } else {
                    errorBlock.innerHTML = "Error: " + data.data;
                    errorBlock.style.display = "block";
                }
            })
            .catch(error => {
                spinner.style.display = "none";
                errorBlock.innerHTML = "Error: " + error;
                errorBlock.style.display = "block";
            });
    });

    // Handle Library Manager Form Toggle
    var createLibraryButton = document.getElementById('createLibraryButton');
    var createLibraryForm = document.getElementById('createLibraryForm');

    if (createLibraryButton) {
        createLibraryButton.onclick = function () {
            createLibraryForm.style.display = createLibraryForm.style.display === 'none' ? 'block' : 'none';
        };
    }


    // Initialize DataTable for Library Manager
    let manageTable = new DataTable('#library-manage-table', {
        searchable: true,
        sortable: true,
        perPageSelect: true,
        perPage: 10,
    });
});
