<?php
session_start();

// Only allow admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Make sure token exists
if (!isset($_SESSION['token'])) {
    die("API token missing. Please log in again.");
}

$apiToken = $_SESSION['token']; // <-- Correct variable name
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Pond Management</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
/* --- Reset & Body --- */
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Poppins', sans-serif; display:flex; min-height:100vh; background:#f5f6fa; color:#333; }

/* --- Sidebar --- */
.sidebar {
    width:220px; background:#fff; box-shadow:2px 0 15px rgba(0,0,0,0.1);
    display:flex; flex-direction:column; padding:25px 10px;
    border-top-right-radius:20px; border-bottom-right-radius:20px; height:100vh;
}
.sidebar a { color:#333; text-decoration:none; margin-bottom:15px; font-weight:500; padding:12px; border-radius:10px; transition:all 0.3s; }
.sidebar a:hover, .sidebar a.active { color:#fff; background-color:#007BFF; }

/* --- Main content --- */
.main-content { flex:1; padding:30px; display:flex; flex-direction:column; align-items:center; }
.main-content h2 { margin-bottom:20px; color:#007BFF; font-size:26px; }

/* --- Table --- */
table { border-collapse:collapse; width:100%; max-width:950px; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.1); }
th, td { border:1px solid #e1e1e1; padding:12px; text-align:left; }
th { background-color:#007BFF; color:#fff; font-weight:500; }
tr:nth-child(even){ background:#f9f9f9; }
tr:hover { background:#f1f1f1; }

/* --- Buttons --- */
#toggleFormBtn { padding:10px 20px; margin-bottom:20px; cursor:pointer; background:#007BFF; color:#fff; border:none; border-radius:8px; font-weight:500; transition:0.2s; }
#toggleFormBtn:hover { background:#0056b3; }
a.editBtn { color:#007BFF; text-decoration:none; font-weight:500; }
a.editBtn:hover { text-decoration:underline; }

/* --- Modal Styles --- */
.modal { display:none; position:fixed; z-index:999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); }
.modal-content { background:#fff; margin:auto; padding:25px; border-radius:12px; width:420px; position:relative; box-shadow:0 8px 25px rgba(0,0,0,0.25); }
.modal-content h3 { margin-bottom:20px; color:#007BFF; }
.close { position:absolute; top:10px; right:15px; font-size:28px; font-weight:bold; cursor:pointer; color:#aaa; }
.close:hover { color:#000; }
.modal-content input, .modal-content select, .modal-content button {
    width:100%; margin-bottom:12px; padding:10px; border-radius:6px; border:1px solid #ccc;
}
.modal-content button { background:#28a745; color:#fff; border:none; cursor:pointer; font-weight:500; }
.modal-content button:hover { background:#218838; }

/* --- Messages --- */
.success { color:green; margin-bottom:10px; font-weight:500; }
.error { color:red; margin-bottom:10px; font-weight:500; }

/* --- Responsive --- */
@media(max-width:768px){
    .sidebar{ width:180px; padding:20px 5px; }
    .main-content{ padding:20px 10px; }
    table, th, td{ font-size:13px; }
    .modal-content{ width:90%; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
<a href="analytics.php" >Dashboard</a>
<a href="pond.php" class="active">Create Pond</a>
<a href="admin_supplies.php">Inventory</a>
<a href="activitylog.php">Activity Log</a>
<a href="admin_reports.php" >Reports</a>
<a href="approval.php">Approval</a>
</div>

<!-- Main Content -->
<div class="main-content">
<h2>Pond Management</h2>
<button id="toggleFormBtn">➕ Add New Pond</button>
<div id="message"></div>

<table>
<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Type</th>
    <th>Category</th>
    <th>Location</th>
    <th>Assigned Workers</th>
    <th>Actions</th>
</tr>
</thead>
<tbody id="pondTableBody"></tbody>
</table>
</div>

<!-- Add Pond Modal -->
<div id="addModal" class="modal">
<div class="modal-content">
<span class="close" id="addClose">&times;</span>
<h3>Add New Pond</h3>
<form id="addPondForm">
<label>Pond Name:</label>
<input type="text" name="name" required>

<label>Type:</label>
<select name="type" required>
<option value="">-- Select Type --</option>
<option value="growout">Grow Out</option>
<option value="fingerlings">Fingerlings</option>
<option value="breeders">Breeders</option>
</select>

<label>Category:</label>
<select name="category" required>
<option value="">-- Select Category --</option>
<option value="mud">Mud</option>
<option value="concrete">Concrete</option>
</select>

<label>Location:</label>
<input type="text" name="location">

<label>Assign Workers:</label>
<select name="workers[]" id="add_workers" multiple></select>

<button type="submit">Add Pond & Assign Workers</button>
</form>
</div>
</div>

<!-- Edit Pond Modal -->
<div id="editModal" class="modal">
<div class="modal-content">
<span class="close" id="editClose">&times;</span>
<h3>Edit Pond</h3>
<form id="editPondForm">
<input type="hidden" name="pond_id" id="edit_pond_id">

<label>Pond Name:</label>
<input type="text" name="name" id="edit_name" required>

<label>Type:</label>
<select name="type" id="edit_type" required>
<option value="">-- Select Type --</option>
<option value="growout">Grow Out</option>
<option value="fingerlings">Fingerlings</option>
<option value="breeders">Breeders</option>
</select>

<label>Category:</label>
<select name="category" id="edit_category" required>
<option value="">-- Select Category --</option>
<option value="mud">Mud</option>
<option value="concrete">Concrete</option>
</select>

<label>Location:</label>
<input type="text" name="location" id="edit_location">

<label>Assign Workers:</label>
<select name="workers[]" id="edit_workers" multiple></select>

<button type="submit">Update Pond</button>
</form>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const apiBase = "http://localhost:8000/api";
    const token = "<?php echo $apiToken; ?>";

    const messageDiv = document.getElementById('message');
    const pondTableBody = document.getElementById('pondTableBody');

    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');
    const toggleBtn = document.getElementById('toggleFormBtn');
    const addClose = document.getElementById('addClose');
    const editClose = document.getElementById('editClose');

    toggleBtn.onclick = () => addModal.style.display = 'block';
    addClose.onclick = () => addModal.style.display = 'none';
    editClose.onclick = () => editModal.style.display = 'none';
    window.onclick = e => { 
        if(e.target==addModal) addModal.style.display='none'; 
        if(e.target==editModal) editModal.style.display='none'; 
    }

    let workersList = [];

    // Fetch all workers
    async function fetchWorkers() {
        try {
            const res = await fetch(`${apiBase}/users/workers/approved`, {
                headers: { 
                    'Authorization': `Bearer ${token}`, 
                    'Accept': 'application/json' 
                }
            });
            if(res.status===401) throw new Error("Unauthorized! Token may be invalid.");
            const data = await res.json();
            workersList = Array.isArray(data) ? data : [];
            const addSelect = document.getElementById('add_workers');
            const editSelect = document.getElementById('edit_workers');
            addSelect.innerHTML = '';
            editSelect.innerHTML = '';
            workersList.forEach(w => {
                addSelect.innerHTML += `<option value="${w.id}">${w.fullname}</option>`;
                editSelect.innerHTML += `<option value="${w.id}">${w.fullname}</option>`;
            });
        } catch(err) { 
            console.error(err); 
            messageDiv.innerHTML = `<p class='error'>${err.message}</p>`; 
        }
    }

    // Fetch all ponds
    async function fetchPonds() {
        try {
            const res = await fetch(`${apiBase}/ponds`, {
                headers: { 
                    'Authorization': `Bearer ${token}`, 
                    'Accept': 'application/json' 
                }
            });
            if(res.status===401) throw new Error("Unauthorized! Token may be invalid.");
            const data = await res.json();
            const ponds = Array.isArray(data.data) ? data.data : [];
            pondTableBody.innerHTML = '';
            ponds.forEach(p => {
                const workers = p.workers ? p.workers.map(w=>w.fullname).join(', ') : '—';
                pondTableBody.innerHTML += `
                <tr>
                    <td>${p.id}</td>
                    <td>${p.name}</td>
                    <td>${p.type}</td>
                    <td>${p.category}</td>
                    <td>${p.location || ''}</td>
                    <td>${workers}</td>
                    <td>
                        <a href="javascript:void(0);" class="editBtn" data-id="${p.id}">Edit</a> |
                        <a href="javascript:void(0);" class="deleteBtn" data-id="${p.id}">Delete</a>
                    </td>
                </tr>`;
            });
            attachRowEvents();
        } catch(err){ console.error(err); messageDiv.innerHTML = `<p class='error'>${err.message}</p>`; }
    }

    function attachRowEvents() {
        document.querySelectorAll(".editBtn").forEach(btn => {
            btn.onclick = async function(){
                const id = this.dataset.id;
                const res = await fetch(`${apiBase}/ponds/${id}`, { 
                    headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
                });
                const data = await res.json();
                const p = data.pond || data;
                document.getElementById('edit_pond_id').value = p.id;
                document.getElementById('edit_name').value = p.name;
                document.getElementById('edit_type').value = p.type;
                document.getElementById('edit_category').value = p.category;
                document.getElementById('edit_location').value = p.location || '';
                const selectedWorkers = p.workers ? p.workers.map(w=>w.id) : [];
                const options = document.getElementById('edit_workers').options;
                for(let i=0;i<options.length;i++){ options[i].selected = selectedWorkers.includes(parseInt(options[i].value)); }
                editModal.style.display='block';
            };
        });

        document.querySelectorAll(".deleteBtn").forEach(btn => {
            btn.onclick = async function(){
                if(confirm('Delete this pond?')){
                    const id = this.dataset.id;
                    const res = await fetch(`${apiBase}/ponds/${id}`, { 
                        method:'DELETE', 
                        headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    messageDiv.innerHTML = `<p class='success'>${data.message}</p>`;
                    fetchPonds();
                }
            };
        });
    }

    // Add Pond
    document.getElementById('addPondForm').onsubmit = async function(e){
        e.preventDefault();
        const form = new FormData(this);
        const payload = {
            name: form.get('name'),
            type: form.get('type'),
            category: form.get('category'),
            location: form.get('location'),
            workers: form.getAll('workers[]')
        };
        const res = await fetch(`${apiBase}/ponds`, {
            method:'POST',
            headers:{'Content-Type':'application/json','Authorization':`Bearer ${token}`},
            body:JSON.stringify(payload)
        });
        const data = await res.json();
        if(res.status==201){
            messageDiv.innerHTML=`<p class='success'>${data.message}</p>`;
            addModal.style.display='none';
            fetchPonds();
            this.reset();
        }else{
            messageDiv.innerHTML=`<p class='error'>${data.message || JSON.stringify(data.errors)}</p>`;
        }
    };

    // Edit Pond
    document.getElementById('editPondForm').onsubmit = async function(e){
        e.preventDefault();
        const form = new FormData(this);
        const id = form.get('pond_id');
        const payload = {
            name: form.get('name'),
            type: form.get('type'),
            category: form.get('category'),
            location: form.get('location'),
            workers: form.getAll('workers[]')
        };
        const res = await fetch(`${apiBase}/ponds/${id}`, {
            method:'PUT',
            headers:{'Content-Type':'application/json','Authorization':`Bearer ${token}`},
            body:JSON.stringify(payload)
        });
        const data = await res.json();
        if(res.status==200){
            messageDiv.innerHTML=`<p class='success'>${data.message}</p>`;
            editModal.style.display='none';
            fetchPonds();
        }else{
            messageDiv.innerHTML=`<p class='error'>${data.message || JSON.stringify(data.errors)}</p>`;
        }
    };

    // Initialize
    fetchWorkers();
    fetchPonds();

});
</script>
</body>
</html>
