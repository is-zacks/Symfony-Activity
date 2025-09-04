import $ from 'jquery';
import DataTable from 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';

// Estilos
import 'bootstrap/dist/css/bootstrap.min.css';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.css';


document.addEventListener('DOMContentLoaded', () => {
    const teamsTable = $('#teams-table').DataTable({
        ajax: '/team/api/teams',
        columns: [
            { data: 'id' },
            { data: 'teamName' },
            { data: 'city' },
            {
                data: 'id',
                className: 'text-center',
                render: function(data, type, row) {
                    return `
                        <a href="/team/${row.id}" class="btn btn-sm btn-info"><i class="bi bi-eye"></i> Show</a>
                        <a href="/team/${row.id}/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
                        <button class="btn btn-sm btn-danger delete-btn" data-id="${row.id}" data-token="${row.csrf_token}">Delete</button>

                    `;
                }
            }
        ],
        responsive: true,
        destroy: true,
    });

    // Manejar borrado con AJAX
    $('#teams-table tbody').on('click', '.delete-btn', function() {
        const teamId = $(this).data('id');
        const token = $(this).data('token');

        if (!confirm('Are you sure you want to delete this team?')) return;

        $.ajax({
            url: `/team/${teamId}/delete`, // <- aquí está el cambio
            type: 'POST',
            data: { _token: token },
            success: function(response) {
                if(response.success){
                    teamsTable.ajax.reload(null, false);
                } else {
                    alert('Could not delete team');
                }
            },
            error: function() { alert('Error deleting team'); }
        });

    });

});
