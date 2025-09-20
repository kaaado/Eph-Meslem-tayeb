function updateDateConstraints() {
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    
    if (dateDebut && dateFin) {
        // Set max on start date to be the end date (if set)
        if (dateFin.value) {
            dateDebut.max = dateFin.value;
        } else {
            dateDebut.removeAttribute('max');
        }
        
        // Set min on end date to be the start date (if set)
        if (dateDebut.value) {
            dateFin.min = dateDebut.value;
        } else {
            dateFin.removeAttribute('min');
        }
        
        // If start date is after end date and both have values, reset end date
        if (dateDebut.value && dateFin.value && dateDebut.value > dateFin.value) {
            dateFin.value = dateDebut.value;
        }
    }
}

        // Search functionality
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('filter_date').checked) {
        updateDateConstraints();
    }
            const searchInput = document.getElementById('searchInput');
            const productsTable = document.getElementById('productsTable');
            const noResults = document.getElementById('noResults');
            const rows = productsTable.querySelectorAll('tbody tr');
            
          searchInput.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    let hasResults = false;
    
    rows.forEach(row => {
        const productName = row.getAttribute('data-product-name');
        if (productName.includes(searchTerm)) {
            row.style.display = '';
            hasResults = true;
        } else {
            row.style.display = 'none';
        }
    });
    
   const printBtn = document.querySelector('a.btn-primary[href^="print_products.php"]');
if (printBtn) {
    printBtn.addEventListener('click', function(e) {
        const currentSearchTerm = searchInput.value.toLowerCase();
        const url = new URL(this.href);
        if (currentSearchTerm) {
            url.searchParams.set('search_term', currentSearchTerm);
        } else {
            url.searchParams.delete('search_term');
        }
        this.href = url.toString();
    });
}

    
    // Show/hide no results message
    if (!hasResults && searchTerm.length > 0) {
        noResults.style.display = 'block';
        productsTable.style.display = 'none';
    } else {
        noResults.style.display = 'none';
        productsTable.style.display = 'table';
    }
});
            
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                    
                    // Add visual feedback
                    searchInput.classList.add('search-highlight');
                    searchInput.style.boxShadow = '0 0 0 3px rgba(52, 152, 219, 0.5)';
                    searchInput.style.transition = 'box-shadow 0.3s ease';
                    
                    // Remove highlight after 1.5 seconds
                    setTimeout(() => {
                        searchInput.classList.remove('search-highlight');
                        searchInput.style.boxShadow = '';
                    }, 1500);
                }
            });
     // Date filter toggle
    document.getElementById('filter_date').addEventListener('change', function() {
        var dateFiltersStart = document.getElementById('date-filters');
        var dateFiltersEnd = document.getElementById('date-filters-end');
        
        if (this.checked) {
            dateFiltersStart.style.display = '';
            dateFiltersEnd.style.display = '';
            dateFiltersStart.querySelectorAll('input').forEach(input => input.required = true);
            dateFiltersEnd.querySelectorAll('input').forEach(input => input.required = true);
            updateDateConstraints(); 
        } else {
            dateFiltersStart.style.display = 'none';
            dateFiltersEnd.style.display = 'none';
            dateFiltersStart.querySelectorAll('input').forEach(input => input.required = false);
            dateFiltersEnd.querySelectorAll('input').forEach(input => input.required = false);
        }
    });
    
    // Fournisseur filter toggle
    document.getElementById('filter_fournisseur').addEventListener('change', function() {
        var fournisseurFilters = document.getElementById('fournisseur-filters');
        
        if (this.checked) {
            fournisseurFilters.style.display = '';
            fournisseurFilters.querySelector('select').required = true;
        } else {
            fournisseurFilters.style.display = 'none';
            fournisseurFilters.querySelector('select').required = false;
        }
    });
     
   
            // History modal functionality
            document.querySelectorAll('.history-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productName = this.getAttribute('data-product-name');
                    const prixHistory = JSON.parse(this.getAttribute('data-prix-history'));
                    const dateHistory = JSON.parse(this.getAttribute('data-date-history'));
                    const quantiteHistory = JSON.parse(this.getAttribute('data-quantite-history'));
                    const fourHistory = JSON.parse(this.getAttribute('data-four-history'));
                    const fournisseurs = JSON.parse(this.getAttribute('data-fournisseurs'));
                    
                    document.getElementById('productNameTitle').innerHTML = `Nom de Produit:<span class='text-bold text-muted fs-5'> ${productName}</span>`;
                    const tableBody = document.getElementById('historyTableBody');
                    tableBody.innerHTML = '';
                    
                    // Combine and sort history
                    const combined = dateHistory.map((date, i) => ({
                        date: new Date(date),
                        price: parseFloat(prixHistory[i]),
                        quantity: parseInt(quantiteHistory[i]),
                        four: fourHistory[i]
                    })).sort((a, b) => b.date - a.date);
                    
                    combined.forEach((entry, index) => {
                        const row = document.createElement('tr');
                        
                        // Date
                        const dateCell = document.createElement('td');
                        dateCell.textContent = entry.date.toLocaleDateString('fr-FR') + ' ' + 
                                            entry.date.toLocaleTimeString('fr-FR');
                        
                        // Supplier
                        const fourCell = document.createElement('td');
                        const foundFour = fournisseurs.find(f => f.id == entry.four);
                        
                        if (foundFour) {
                            fourCell.textContent = foundFour.nom;
                            
                            // Add inactive badge if supplier status is inactive
                            if (foundFour.status && foundFour.status.toLowerCase() === 'inactive') {
                                const statusSpan = document.createElement('span');
                                statusSpan.textContent = 'inactif';
                                statusSpan.className = 'badge-inactive';
                                fourCell.appendChild(document.createTextNode(' '));
                                fourCell.appendChild(statusSpan);
                            }
                        } else {
                            fourCell.textContent = `Inconnu (ID: ${entry.four})`;
                        }
                        
                        // Price
                        const priceCell = document.createElement('td');
                        priceCell.textContent = entry.price.toFixed(2).replace('.', ',') + ' DA';
                        
                        // Quantity
                        const quantityCell = document.createElement('td');
                        quantityCell.textContent = entry.quantity;
                        
                        // Price variation
                        const priceVarCell = document.createElement('td');
                        if (index < combined.length - 1) {
                            const prevPrice = combined[index + 1].price;
                            const variation = entry.price - prevPrice;
                            const percent = (variation / prevPrice) * 100;
                            
                            if (variation > 0) {
                                priceVarCell.innerHTML = `<span class="text-danger">
                                    <i class="bi bi-arrow-up"></i> ${variation.toFixed(2)} DA (+${percent.toFixed(2)}%)
                                </span>`;
                            } else if (variation < 0) {
                                priceVarCell.innerHTML = `<span class="text-success">
                                    <i class="bi bi-arrow-down"></i> ${variation.toFixed(2)} DA (${percent.toFixed(2)}%)
                                </span>`;
                            } else {
                                priceVarCell.innerHTML = "<span class='text-muted'>≡ Stable</span>";
                            }
                        } else {
                            priceVarCell.innerHTML = "<span class='text-muted'>Premier prix</span>";
                        }
                        
                        // Quantity variation
                        const quantityVarCell = document.createElement('td');
                        if (index < combined.length - 1) {
                            const prevQuantity = combined[index + 1].quantity;
                            const variation = entry.quantity - prevQuantity;
                            
                            if (variation > 0) {
                                quantityVarCell.innerHTML = `<span class="text-success">
                                    <i class="bi bi-plus-circle"></i> +${variation}
                                </span>`;
                            } else if (variation < 0) {
                                quantityVarCell.innerHTML = `<span class="text-danger">
                                    <i class="bi bi-dash-circle"></i> ${variation}
                                </span>`;
                            } else {
                                quantityVarCell.innerHTML = "<span class='text-muted'>≡ Stable</span>";
                            }
                        } else {
                            quantityVarCell.innerHTML = "<span class='text-muted'>Stock initial</span>";
                        }
                        
                        // Append cells
                        row.appendChild(dateCell);
                        row.appendChild(fourCell);
                        row.appendChild(priceCell);
                        row.appendChild(quantityCell);
                        row.appendChild(priceVarCell);
                        row.appendChild(quantityVarCell);
                        
                        tableBody.appendChild(row);
                    });
                });
            });
        });