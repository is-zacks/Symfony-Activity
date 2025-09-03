import './bootstrap.js';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import $ from 'jquery';

// DataTables + Bootstrap 5
import DataTable from 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';
//import 'datatables.net'

// Estilos de DataTables
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.css';

// Tus estilos
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

// Inicialización global (ejemplo para todas las tablas con class .datatable)
document.addEventListener('DOMContentLoaded', () => {
    const playersTable = $('#players-table').DataTable({
        ajax: '/player/api/players',
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'lastName' },
            { data: 'age' },
            { data: 'position', render: (data) => `<span class="badge bg-info text-dark">${data}</span>` },
            { data: 'team' },
            { data: 'tournaments', render: (data) => data ? `<span class="badge bg-secondary">${data}</span>` : '<span class="text-muted">No tournaments</span>' },
            {
                data: 'id',
                className: 'text-center',
                render: function(data, type, row) {
                    return `
        <a href="/player/${row.id}" class="btn btn-sm btn-primary"><i class="bi bi-eye"></i> Show</a>
        <a href="/player/${row.id}/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
        <button class="btn btn-sm btn-danger delete-btn" data-id="${row.id}" data-token="${row.csrf_token}">Delete</button>
    `;
                }

            }
        ],
        responsive: true,
        destroy: true,
    });
// Recargar tabla si el query param refreshTable=true
    if (new URLSearchParams(window.location.search).get('refreshTable') === 'true') {
        setTimeout(() => {
            playersTable.ajax.reload(null, false);
        }, 100);
    }
    // Manejar borrado con AJAX
    $('#players-table tbody').on('click', '.delete-btn', function() {
        const playerId = $(this).data('id');
        const token = $(this).data('token'); // token individual

        if (!confirm('Are you sure you want to delete this player?')) return;

        $.ajax({
            url: `/player/${playerId}/delete`,
            type: 'POST',
            data: { _token: $(this).data('token') },
            success: function(response) {
                if(response.success){
                    playersTable.ajax.reload(null, false);
                } else {
                    alert('Could not delete player');
                }
            },
            error: function() { alert('Error deleting player'); }
        });
    });
});

