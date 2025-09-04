import $ from 'jquery';
// Bootstrap
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';

// DataTables + Bootstrap 5
import 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.css';

document.addEventListener('DOMContentLoaded', () => {
    const tournamentsTable = $('#tournaments-table').DataTable({
        ajax: '/tournament/api/tournaments', // API que devuelva JSON de torneos
        columns: [
            { data: 'id' },
            { data: 'tournamentName' },
            {
                data: 'startDate',
                render: function(data) {
                    return data ? new Date(data).toLocaleDateString() : '';
                }
            },
            {
                data: 'endDate',
                render: function(data) {
                    return data ? new Date(data).toLocaleDateString() : '';
                }
            },
            {
                data: 'id',
                className: 'text-center',
                render: function(data, type, row) {
                    return `
                        <a href="/tournament/${row.id}" class="btn btn-sm btn-primary"><i class="bi bi-eye"></i> Show</a>
                        <a href="/tournament/${row.id}/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
                        <button class="btn btn-sm btn-danger delete-btn" data-id="${row.id}" data-token="${row.csrf_token}">Delete</button>
                    `;
                }
            }
        ],
        responsive: true,
        destroy: true,
    });

    // Borrar torneo con AJAX
    $('#tournaments-table tbody').on('click', '.delete-btn', function() {
        const tournamentId = $(this).data('id');
        const token = $(this).data('token');

        if (!confirm('Are you sure you want to delete this tournament?')) return;

        $.ajax({
            url: `/tournament/${tournamentId}/delete`,
            type: 'POST',
            data: { _token: token },
            success: function(response) {
                if (response.success) {
                    tournamentsTable.ajax.reload(null, false);
                } else {
                    alert('Could not delete tournament');
                }
            },
            error: function() { alert('Error deleting tournament'); }
        });
    });
});
