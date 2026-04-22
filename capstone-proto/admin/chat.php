<?php
require_once '../includes/config.php';

// Check if logged in & is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$pageTitle = "Admin Community Chat";
$baseUrl = "../";
include '../includes/layouts/header.php';
include '../includes/layouts/sidebar.php';
?>

<div class="p-3 p-md-4 animate-fade-in">
    <div class="row g-3 g-md-4" style="height: calc(100vh - 140px); min-height: 500px;">
        <!-- Chat Groups Sidebar -->
        <div class="col-lg-4 col-md-5 h-100">
            <div class="card h-100 shadow-sm border-0 overflow-hidden" style="border-radius: 20px;">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-truncate">Chats</h5>
                    <div class="d-flex gap-1">
                        <button class="btn btn-primary-soft btn-sm rounded-circle" data-bs-toggle="modal" data-bs-target="#newPrivateChatModal" title="New Private Chat" style="width: 32px; height: 32px; padding: 0;">
                            <i class="fas fa-comment-medical" style="font-size: 0.8rem;"></i>
                        </button>
                        <button class="btn btn-light btn-sm rounded-circle" data-bs-toggle="modal" data-bs-target="#createGroupModal" style="width: 32px; height: 32px; padding: 0;">
                            <i class="fas fa-plus" style="font-size: 0.8rem;"></i>
                        </button>

                    </div>
                </div>
                <div class="card-body p-0 overflow-auto custom-scrollbar">
                    <div id="group-list" class="list-group list-group-flush">
                        <div class="text-center p-5 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="col-lg-8 col-md-7 h-100">
            <div class="card h-100 shadow-sm border-0 overflow-hidden" style="border-radius: 20px; display: none;" id="chat-container">
                <div class="card-header bg-white py-2 py-md-3 border-0 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center overflow-hidden">
                        <div id="current-group-photo-container" class="me-2 me-md-3 flex-shrink-0">
                            <div class="stat-icon bg-primary text-white" style="width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-users" style="font-size: 0.9rem;"></i>
                            </div>
                        </div>
                        <div class="overflow-hidden">
                            <h6 class="fw-bold mb-0 text-truncate" id="current-group-name" style="font-size: 0.95rem;">Select a Group</h6>
                            <div class="d-flex align-items-center">
                                <small class="text-muted" id="current-group-role" style="font-size: 0.7rem;">--</small>
                                <span class="badge bg-danger-soft text-danger ms-2" style="font-size: 0.55rem;">ADMIN ACCESS</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-1">
                        <button class="btn btn-light btn-sm rounded-pill px-2 px-md-3" onclick="bumpGroup()" title="Bump Group">
                            <i class="fas fa-arrow-up"></i>
                        </button>
                        <button class="btn btn-light btn-sm rounded-pill px-2 px-md-3" onclick="openShareModal()" style="font-size: 0.75rem;">
                            <i class="fas fa-share-alt me-md-1"></i> <span class="d-none d-md-inline">Share</span>
                        </button>
                        <button class="btn btn-light btn-sm rounded-circle" onclick="openGroupSettings()" style="width: 32px; height: 32px; padding: 0;">
                            <i class="fas fa-cog" style="font-size: 0.8rem;"></i>
                        </button>
                    </div>
                </div>
                <div id="pinned-message-bar" class="bg-white border-bottom px-3 py-2" style="display: none;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center overflow-hidden">
                            <i class="fas fa-thumbtack text-primary me-2 flex-shrink-0" style="font-size: 0.8rem;"></i>
                            <div id="pinned-message-text" class="text-truncate small fw-bold text-muted"></div>
                        </div>
                        <button class="btn btn-link btn-sm p-0 text-muted" onclick="unpinMessage()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body bg-light p-0 overflow-hidden d-flex" style="background: #f8f9fa !important;">
                    <!-- Message Area -->
                    <div id="message-area" class="flex-grow-1 overflow-auto p-3 p-md-4" style="background: #f0f2f5 !important;"></div>

                    <!-- Integrated Settings Sidebar -->
                    <div id="settings-sidebar" class="bg-white border-start h-100 overflow-auto custom-scrollbar" style="width: 0; transition: width 0.3s ease; visibility: hidden;">
                        <div class="p-3" style="min-width: 280px;">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h6 class="fw-bold mb-0">Group Details</h6>
                                <button class="btn btn-link btn-sm text-muted p-0" onclick="toggleSettings()"><i class="fas fa-times"></i></button>
                            </div>

                            <!-- Group Photo & Name -->
                            <div class="text-center mb-4">
                                <div id="sidebar-photo-preview" class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 80px; height: 80px; overflow: hidden; border: 3px solid #fff;">
                                    <i class="fas fa-users text-muted fa-2x"></i>
                                </div>
                                <h6 class="fw-bold mb-1" id="sidebar-group-name">Group Name</h6>
                                <small class="text-muted d-block mb-3">ADMIN ACCESS</small>
                                
                                <div class="sidebar-admin-actions">
                                    <label class="btn btn-xs btn-outline-primary rounded-pill px-3 mb-2" style="font-size: 0.65rem;">
                                        Change Photo
                                        <input type="file" id="group-photo-input" class="d-none" accept="image/*" onchange="uploadGroupPhoto()">
                                    </label>
                                    <div class="input-group input-group-sm mt-2">
                                        <input type="text" id="rename-group-input" class="form-control border-0 bg-light small" style="font-size: 0.75rem;" placeholder="Rename group">
                                        <button class="btn btn-primary" onclick="renameGroup()"><i class="fas fa-check"></i></button>
                                    </div>
                                </div>
                            </div>

                            <hr class="opacity-10">

                            <!-- Members Section -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label class="form-label fw-bold small text-uppercase mb-0" style="font-size: 0.65rem; color: #65676b;">Manage Members</label>
                                <button class="btn btn-xs btn-primary-soft rounded-pill" onclick="openAddMemberModal()" style="font-size: 0.6rem;">
                                    <i class="fas fa-user-plus me-1"></i> Add
                                </button>
                            </div>
                            <div id="member-list" class="list-group list-group-flush mb-3">
                                <!-- Approved Members list -->
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                                <label class="form-label fw-bold small text-uppercase mb-0" style="font-size: 0.65rem; color: #65676b;">Pending Members</label>
                            </div>
                            <div id="pending-member-list" class="list-group list-group-flush mb-3">
                                <!-- Pending Members list -->
                            </div>

                            <hr class="opacity-10">

                            <!-- Media, Files, and Links Section -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label class="form-label fw-bold small text-uppercase mb-0" style="font-size: 0.65rem; color: #65676b;">Shared Content</label>
                            </div>
                            <ul class="nav nav-pills nav-justified bg-light p-1 mb-3 rounded-pill" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active rounded-pill small fw-bold py-1" data-bs-toggle="pill" data-bs-target="#shared-media">Media</button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link rounded-pill small fw-bold py-1" data-bs-toggle="pill" data-bs-target="#shared-files">Files</button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link rounded-pill small fw-bold py-1" data-bs-toggle="pill" data-bs-target="#shared-links">Links</button>
                                </li>
                            </ul>
                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="shared-media">
                                    <div id="media-grid" class="row row-cols-3 g-2"></div>
                                </div>
                                <div class="tab-pane fade" id="shared-files">
                                    <div id="files-list" class="list-group list-group-flush"></div>
                                </div>
                                <div class="tab-pane fade" id="shared-links">
                                    <div id="links-list" class="list-group list-group-flush"></div>
                                </div>
                            </div>

                            <hr class="opacity-10">

                            <!-- Search Conversation Section -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label class="form-label fw-bold small text-uppercase mb-0" style="font-size: 0.65rem; color: #65676b;">Search Conversation</label>
                            </div>
                            <div class="input-group input-group-sm mb-3">
                                <input type="text" id="search-message-input" class="form-control border-0 bg-light small" style="font-size: 0.75rem;" placeholder="Search messages...">
                                <button class="btn btn-primary" onclick="searchMessages()"><i class="fas fa-search"></i></button>
                            </div>
                            <div id="search-results-list" class="list-group list-group-flush mb-3">
                                <!-- Search results will be loaded here -->
                            </div>

                            <hr class="opacity-10">

                            <!-- Leave Chat Button -->
                            <div class="d-grid mt-4">
                                <button class="btn btn-danger btn-sm" onclick="leaveGroup()">Leave Chat</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white border-0 p-2 p-md-3">
                    <form id="chat-form" class="d-flex gap-2 align-items-center position-relative">
                        <div id="mention-list" class="position-absolute bottom-100 start-0 bg-white shadow rounded-3 border-0 overflow-hidden mb-2 d-none" style="z-index: 1000; min-width: 200px; max-height: 200px; overflow-y: auto;"></div>
                        <input type="hidden" id="current-group-id">
                        <label class="btn btn-light btn-sm rounded-circle mb-0 flex-shrink-0" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                            <i class="fas fa-image" style="font-size: 0.9rem;"></i>
                            <input type="file" id="photo-input" accept="image/*" class="d-none">
                        </label>
                        <input type="text" id="chat-input" class="form-control border-0 bg-light py-2 rounded-pill px-3 px-md-4" style="font-size: 0.9rem;" placeholder="Type your message..." required autocomplete="off">
                        <button type="submit" class="btn btn-primary rounded-pill px-3 px-md-4 shadow-sm flex-shrink-0" style="height: 38px;">
                            <i class="fas fa-paper-plane" style="font-size: 0.9rem;"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Placeholder -->
            <div class="card h-100 shadow-sm border-0 text-center d-flex align-items-center justify-content-center" id="chat-placeholder" style="border-radius: 20px; background: #fff;">
                <div class="p-4 p-md-5">
                        <div class="stat-icon bg-light text-muted mx-auto mb-3 mb-md-4" style="width: 80px; height: 80px; font-size: 2.5rem; border-radius: 20px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-comment-dots opacity-25"></i>
                    </div>
                    <h5 class="fw-bold">Chat</h5>
                    <p class="text-muted small">Stay connected with your community members.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- All other modals -->
<!-- Create Group Modal -->
<div class="modal fade" id="createGroupModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Create New Group</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="create-group-form">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Group Name</label>
                        <input type="text" name="name" class="form-control border-0 bg-light" placeholder="e.g., Barangay San Jose Group Chat" required>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary py-3 fw-bold rounded-pill shadow-sm">
                            Create Group Chat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- New Private Chat Modal -->
<div class="modal fade" id="newPrivateChatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-comment-dots me-2"></i>New Private Chat</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 overflow-auto" style="max-height: 400px;">
                <div id="users-list-for-chat" class="list-group list-group-flush"></div>
            </div>
        </div>
    </div>
</div>



<!-- Share Modal -->
<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-success text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-share-alt me-2"></i>Share Resource</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <ul class="nav nav-pills nav-justified bg-light p-2" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active rounded-pill small fw-bold" data-bs-toggle="pill" data-bs-target="#share-evac">Centers</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill small fw-bold" data-bs-toggle="pill" data-bs-target="#share-hotline">Hotlines</button>
                    </li>
                </ul>
                <div class="tab-content p-3 overflow-auto" style="max-height: 350px;">
                    <div class="tab-pane fade show active" id="share-evac">
                        <div id="share-evac-list" class="list-group list-group-flush"></div>
                    </div>
                    <div class="tab-pane fade" id="share-hotline">
                        <div id="share-hotline-list" class="list-group list-group-flush"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-primary text-white py-3 border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Add Member</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 overflow-auto" style="max-height: 400px;">
                <div id="available-users-list" class="list-group list-group-flush"></div>
            </div>
        </div>
    </div>
</div>

<style>
/* Hide page-level scrollbars for the chat page */
html, body { overflow: hidden !important; height: 100vh; }
#content { height: 100vh; overflow: hidden; display: flex; flex-direction: column; }
.animate-fade-in { flex: 1; overflow: hidden; display: flex; flex-direction: column; }

.message-container { display: flex; margin-bottom: 4px; align-items: flex-end; transition: all 0.2s; }
.message-container.mine { flex-direction: row-reverse; }
.message-avatar { width: 32px; height: 32px; border-radius: 50%; background: #0084ff; color: white; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: bold; margin: 0 8px; flex-shrink: 0; opacity: 1; transition: opacity 0.2s; }
.message-container.grouped .message-avatar { opacity: 0; }
.others .message-avatar { background: #65676b; }
.message-content { max-width: 75%; display: flex; flex-direction: column; }
.mine .message-content { align-items: flex-end; }
.message-bubble { padding: 8px 14px; border-radius: 18px; font-size: 0.9rem; position: relative; box-shadow: 0 1px 1px rgba(0,0,0,0.05); line-height: 1.4; word-wrap: break-word; }
.mine .message-bubble { background: #0084ff; color: white; border-bottom-right-radius: 4px; }
.others .message-bubble { background: #e4e6eb; color: #050505; border-bottom-left-radius: 4px; }
.message-container.grouped .mine .message-bubble { border-bottom-right-radius: 18px; border-top-right-radius: 4px; }
.message-container.grouped .others .message-bubble { border-bottom-left-radius: 18px; border-top-left-radius: 4px; }
.message-info { font-size: 0.65rem; color: #65676b; margin-bottom: 2px; margin-left: 8px; margin-right: 8px; }
.message-container.grouped .message-info { display: none; }
.message-image { max-width: 250px; border-radius: 12px; cursor: pointer; transition: 0.2s; margin-top: 2px; }
.message-image:hover { opacity: 0.9; }
.share-card { background: white; border-radius: 12px; padding: 12px; border: 1px solid #ddd; width: 220px; }
.group-item.active { background: rgba(0, 132, 255, 0.1) !important; border-left: 4px solid #0084ff !important; color: #0084ff !important; }
.group-item { cursor: pointer; transition: all 0.2s; border-left: 4px solid transparent; }
.group-item:hover { background: #f8f9fa; }
.message-container:hover .message-dropdown { opacity: 1; }
.btn-message-more { padding: 0; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; color: #65676b; border: none; background: transparent; transition: all 0.2s; }
.btn-message-more:hover { color: #0084ff; background: rgba(0,0,0,0.05); border-radius: 50%; }
.message-dropdown { opacity: 0; transition: opacity 0.2s; align-self: center; margin: 0 4px; }
.mine .bubble-wrapper { flex-direction: row-reverse; }
.bubble-wrapper { display: flex; align-items: center; width: 100%; }
.message-content { max-width: 75%; display: flex; flex-direction: column; }
.mine .message-content { align-items: flex-end; }

/* Custom scrollbar for message area */
#message-area { scroll-behavior: smooth; overflow-y: auto !important; transition: all 0.3s ease; }
#message-area::-webkit-scrollbar { width: 6px; }
#message-area::-webkit-scrollbar-track { background: transparent; }
#message-area::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.1); border-radius: 10px; }
#message-area::-webkit-scrollbar-thumb:hover { background: rgba(0,0,0,0.2); }

/* Custom scrollbar for group list */
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.05); border-radius: 10px; }

#settings-sidebar { transition: width 0.3s ease, visibility 0.3s; }
.mention-item { cursor: pointer; transition: background 0.2s; }
.mention-item:hover { background: #f0f2f5; }
.cursor-pointer { cursor: pointer; }
</style>

<?php 
// Reusing same logic as user side for admin
$sessUserId = json_encode($_SESSION['user_id']);
$sessRole = json_encode($_SESSION['role']);
$sessPhoto = json_encode($_SESSION['profile_photo'] ?? '');

$extraJs = <<<EOD
<script>
document.addEventListener("DOMContentLoaded", function() {
    const CURRENT_USER_ID = $sessUserId;
    const CURRENT_USER_ROLE = $sessRole;
    const CURRENT_USER_PHOTO = $sessPhoto;
    let currentGroupId = null; let currentUserRole = "admin"; let messageInterval = null;
    let userCoords = null;
    
    // Get user location
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(pos => {
            userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        });
    }

    const shareModal = new bootstrap.Modal(document.getElementById("shareModal"));
    const addMemberModal = new bootstrap.Modal(document.getElementById("addMemberModal"));
    const newPrivateChatModal = new bootstrap.Modal(document.getElementById("newPrivateChatModal"));

    window.toggleSettings = function() {
        const sidebar = document.getElementById("settings-sidebar");
        const isVisible = sidebar.style.width === "300px";
        if (!isVisible) {
            sidebar.style.width = "300px";
            sidebar.style.visibility = "visible";
            loadMembers();
        } else {
            sidebar.style.width = "0";
            sidebar.style.visibility = "hidden";
        }
    }

    function loadSharedContent() {
        fetch("../api/chat_api.php?action=get_group_media_files_links&group_id=" + currentGroupId)
            .then(res => res.json()).then(data => {
                if (data.success) {
                    // Media
                    document.getElementById("media-grid").innerHTML = data.media.map(m => 
                        '<div class="col"><img src="../' + m + '" class="img-fluid rounded" style="height: 80px; object-fit: cover; cursor: pointer;" onclick="window.open(\'../' + m + '\')"></div>'
                    ).join("");
                    if (data.media.length === 0) document.getElementById("media-grid").innerHTML = '<div class="col-12 text-center text-muted small py-3">No media shared.</div>';

                    // Files (for now, same as media)
                    document.getElementById("files-list").innerHTML = data.files.map(f => 
                        '<a href="../' + f + '" target="_blank" class="list-group-item list-group-item-action d-flex align-items-center"><i class="fas fa-file-image me-2"></i> ' + f.split('/').pop() + '</a>'
                    ).join("");
                    if (data.files.length === 0) document.getElementById("files-list").innerHTML = '<div class="list-group-item text-center text-muted small py-3">No files shared.</div>';

                    // Links
                    document.getElementById("links-list").innerHTML = data.links.map(l => 
                        '<a href="' + l + '" target="_blank" class="list-group-item list-group-item-action d-flex align-items-center text-primary"><i class="fas fa-link me-2"></i> ' + l + '</a>'
                    ).join("");
                    if (data.links.length === 0) document.getElementById("links-list").innerHTML = '<div class="list-group-item text-center text-muted small py-3">No links shared.</div>';
                }
            });
    }

    window.openGroupSettings = function() {
        toggleSettings();
        loadSharedContent(); // Load shared content when settings sidebar opens
    }

    window.searchMessages = function() {
        const query = document.getElementById("search-message-input").value;
        if (query.length < 2) {
            document.getElementById("search-results-list").innerHTML = "";
            return;
        }
        fetch("../api/chat_api.php?action=search_messages&group_id=" + currentGroupId + "&query=" + query)
            .then(res => res.json()).then(data => {
                if (data.success) {
                    document.getElementById("search-results-list").innerHTML = data.results.map(r => 
                        '<div class="list-group-item list-group-item-action"><div class="d-flex w-100 justify-content-between"><h6 class="mb-1">' + (r.full_name || r.username) + '</h6><small>' + new Date(r.created_at).toLocaleDateString() + '</small></div><p class="mb-1 small">' + r.message + '</p></div>'
                    ).join("");
                    if (data.results.length === 0) document.getElementById("search-results-list").innerHTML = '<div class="list-group-item text-center text-muted small py-3">No results found.</div>';
                }
            });
    }

    window.leaveGroup = function() {
        if (confirm("Are you sure you want to leave this group?")) {
            const fd = new FormData(); fd.append("group_id", currentGroupId);
            fetch("../api/chat_api.php?action=leave_group", {method: "POST", body: fd})
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload(); // Reload to update group list
                    } else {
                        alert(data.message || "Failed to leave group.");
                    }
                });
        }
    }

    function updateSidebarInfo(name, role, photo) {
        document.getElementById("sidebar-group-name").innerText = name;
        document.getElementById("rename-group-input").value = name;
        
        const preview = document.getElementById("sidebar-photo-preview");
        if (photo) {
            preview.innerHTML = '<img src="../' + photo + '" style="width: 100%; height: 100%; object-fit: cover;">';
        } else {
            preview.innerHTML = '<i class="fas fa-users text-muted fa-2x"></i>';
        }
    }

    // Map initialization tracker to avoid duplicates
    const initializedMaps = new Set();

    window.initMessageMap = function(mapId, userLat, userLng, targetLat, targetLng) {
        if (initializedMaps.has(mapId)) return;
        initializedMaps.add(mapId);

        setTimeout(() => {
            try {
                const mapDiv = document.getElementById(mapId);
                if (!mapDiv) return;
                mapDiv.innerHTML = '';

                const chatMap = L.map(mapId, { zoomControl: false, attributionControl: false }).setView([userLat, userLng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(chatMap);

                L.Routing.control({
                    waypoints: [L.latLng(userLat, userLng), L.latLng(targetLat, targetLng)],
                    routeWhileDragging: false,
                    addWaypoints: false,
                    draggableWaypoints: false,
                    show: false,
                    collapsible: true,
                    itinerary: { show: false },
                    lineOptions: { styles: [{ color: '#4361ee', weight: 6, opacity: 0.8 }] },
                    createMarker: function(i, waypoint, n) {
                        const markerColor = i === 0 ? '#4361ee' : '#ef233c';
                        const icon = L.divIcon({
                            className: 'custom-div-icon',
                            html: `<div style='background-color:${markerColor}; width:12px; height:12px; border-radius:50%; border:2px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.3);'></div>`,
                            iconSize: [12, 12],
                            iconAnchor: [6, 6]
                        });
                        return L.marker(waypoint.latLng, { icon: icon });
                    }
                }).addTo(chatMap);

                setTimeout(() => chatMap.invalidateSize(), 500);
            } catch (err) {
                console.error("Chat map error:", err);
            }
        }, 500);
    }

    function loadMyGroups() {
        const list = document.getElementById("group-list");
        fetch("../api/chat_api.php?action=get_groups")
            .then(res => res.json()).then(data => {
                if (data.success) {
                    if (data.groups.length === 0) {
                        list.innerHTML = '<div class="text-center p-5 text-muted small"><i class="fas fa-users-slash d-block mb-2 opacity-50" style="font-size: 1.5rem;"></i>No chats managed yet.</div>';
                        return;
                    }
                    list.innerHTML = data.groups.map(g => {
                        const name = g.is_private ? g.other_user_name : g.name;
                        const photo = g.is_private ? g.other_user_photo : g.group_photo;
                        const firstChar = (name && name.length > 0) ? name[0].toUpperCase() : "?";
                        const normalizedPhoto = photo && photo.startsWith('/') ? photo.slice(1) : photo;
                        
                        let photoHtml = '<div class="avatar bg-light text-primary rounded-circle me-3 d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">' + firstChar + '</div>';
                        if (normalizedPhoto) {
                            photoHtml = '<img src="../' + normalizedPhoto + '" class="rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">';
                        }
                        return "<div class='list-group-item p-3 border-0 group-item " + (currentGroupId == g.id ? "active" : "") + "' data-id='" + g.id + "' data-name='" + name + "' data-photo='" + (photo || "") + "' data-role='" + g.user_role + "'><div class='d-flex align-items-center'>" + photoHtml + "<div class='flex-grow-1 overflow-hidden'><div class='d-flex justify-content-between align-items-center'><h6 class='mb-0 fw-bold small text-heading text-truncate'>" + name + "</h6>" + (g.is_pinned ? "<i class='fas fa-thumbtack pin-icon'></i>" : "") + "</div><small class='text-muted' style='font-size: 0.7rem;'>" + (g.is_private ? "PRIVATE" : g.user_role.toUpperCase()) + "</small></div><div class='ms-2 btn-pin' data-id='" + g.id + "'><i class='fas fa-thumbtack text-muted opacity-50'></i></div></div></div>";
                    }).join("");

                    // Add event listeners
                    document.querySelectorAll(".group-item").forEach(item => {
                        item.addEventListener("click", function(e) {
                            if (e.target.closest(".btn-pin")) return;
                            const id = this.getAttribute("data-id");
                            const name = this.getAttribute("data-name");
                            const role = this.getAttribute("data-role");
                            const photo = this.getAttribute("data-photo");
                            selectGroup(id, name, role, photo);
                        });
                    });

                    document.querySelectorAll(".btn-pin").forEach(btn => {
                        btn.addEventListener("click", function(e) {
                            e.stopPropagation();
                            togglePin(this.getAttribute("data-id"));
                        });
                    });
                } else {
                    list.innerHTML = '<div class="text-center p-5 text-danger small">Error loading chats.</div>';
                }
            })
            .catch(err => {
                console.error(err);
                list.innerHTML = '<div class="text-center p-5 text-danger small">Network error.</div>';
            });
    }

    const privateChatModalEl = document.getElementById("newPrivateChatModal");
    privateChatModalEl.addEventListener("show.bs.modal", function() {
        fetch("../api/chat_api.php?action=get_users_list")
            .then(res => res.json()).then(data => {
                document.getElementById("users-list-for-chat").innerHTML = data.users.map(u => 
                    "<div class='list-group-item p-3 d-flex justify-content-between align-items-center'><div class='d-flex align-items-center'>" + (u.profile_photo ? "<img src='../" + u.profile_photo + "' class='rounded-circle me-2' style='width: 32px; height: 32px; object-fit: cover;'>" : "<div class='avatar bg-light text-primary rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold' style='width: 32px; height: 32px; font-size: 0.7rem;'>" + u.username[0].toUpperCase() + "</div>") + " <small class='fw-bold'>" + (u.full_name || u.username) + "</small></div><button class='btn btn-xs btn-primary rounded-pill' onclick='startPrivateChat(" + u.id + ")'>Message</button></div>"
                ).join("");
            });
    });

    window.startPrivateChat = function(userId) {
        const fd = new FormData(); fd.append("target_user_id", userId);
        fetch("../api/chat_api.php?action=start_private_chat", {method: "POST", body: fd})
            .then(res => res.json()).then(data => {
                if(data.success) {
                    newPrivateChatModal.hide();
                    loadMyGroups();
                }
            });
    }

    window.loadAllGroups = function() {
        fetch("../api/chat_api.php?action=get_all_groups")
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById("all-groups-list").innerHTML = data.groups.map(g => 
                        "<div class='list-group-item p-3 d-flex justify-content-between align-items-center'><div class='d-flex align-items-center'><div class='avatar bg-light text-primary rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold' style='width: 32px; height: 32px; font-size: 0.7rem;'>" + g.name[0].toUpperCase() + "</div><small class='fw-bold'>" + g.name + "</small></div><button class='btn btn-xs btn-primary rounded-pill' onclick='joinGroup(" + g.id + ")'>Join</button></div>"
                    ).join("");
                }
            });
    };

    window.joinGroup = function(groupId) {
        const fd = new FormData(); fd.append("group_id", groupId);
        fetch("../api/chat_api.php?action=join_group", {method: "POST", body: fd})
            .then(res => res.json()).then(data => {
                if(data.success) {
                    const joinGroupModal = bootstrap.Modal.getInstance(document.getElementById("joinGroupModal"));
                    if (joinGroupModal) joinGroupModal.hide();
                    loadMyGroups();
                }
            });
    }



    window.selectGroup = function(id, name, role, photo) {
        currentGroupId = id; document.getElementById("chat-placeholder").style.display = "none";
        document.getElementById("chat-container").style.display = "flex";
        document.getElementById("current-group-name").innerText = name;
        document.getElementById("current-group-id").value = id;

        updateSidebarInfo(name, role, photo);

        // Update photo in header
        const photoContainer = document.getElementById("current-group-photo-container");
        if (photo) {
            photoContainer.innerHTML = '<img src="../' + photo + '" style="width: 40px; height: 40px; border-radius: 12px; object-fit: cover;">';
        } else {
            photoContainer.innerHTML = '<div class="stat-icon bg-primary text-white" style="width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-users" style="font-size: 0.9rem;"></i></div>';
        }

        loadMessages(id);
        if (messageInterval) clearInterval(messageInterval);
        messageInterval = setInterval(() => loadMessages(id), 3000);
    }

    function loadMessages(id) {
        fetch("../api/chat_api.php?action=get_messages&group_id=" + id)
            .then(res => res.json()).then(data => {
                if (data.success) {
                    const area = document.getElementById("message-area");
                    if (!area) return;
                    const atBottom = area.scrollHeight - area.scrollTop <= area.clientHeight + 100;
                    
                    let lastUserId = null;
                    let lastTime = null;

                    // Check for pinned message
                    const pinnedMsg = data.messages ? data.messages.find(m => m.is_pinned == 1 && m.is_deleted == 0) : null;
                    const pinnedBar = document.getElementById("pinned-message-bar");
                    if (pinnedMsg) {
                        pinnedBar.style.display = "block";
                        document.getElementById("pinned-message-text").innerText = pinnedMsg.message;
                    } else {
                        pinnedBar.style.display = "none";
                    }

                    if (!data.messages || data.messages.length === 0) {
                        area.innerHTML = '<div class="text-center p-5 text-muted small"><i class="fas fa-comment-slash d-block mb-2 opacity-50" style="font-size: 1.5rem;"></i>No messages here yet.</div>';
                        return;
                    }

                    area.innerHTML = data.messages.map(m => {
                        if (m.is_deleted == 1) return "";

                        const isMine = m.user_id == CURRENT_USER_ID;
                        const name = m.nickname || m.full_name || m.username || "Unknown User";
                        const msgDate = new Date(m.created_at);
                        const time = isNaN(msgDate.getTime()) ? "--:--" : msgDate.toLocaleTimeString([], {hour:"2-digit", minute:"2-digit"});
                        
                        // Grouping logic: same user and within 2 minutes
                        const isGrouped = lastUserId === m.user_id && 
                                        lastTime && !isNaN(msgDate - lastTime) && (msgDate - lastTime) < 120000;
                        
                        lastUserId = m.user_id;
                        lastTime = msgDate;

                        let content = '<div class="message-bubble position-relative">' + 
                            (m.message || "") + 
                            (m.is_edited == 1 ? '<small class="text-muted opacity-50 ms-1" style="font-size: 0.6rem;">(edited)</small>' : "") + 
                        '</div>';

                        const dropdownHtml = "<div class='dropdown message-dropdown'><button class='btn-message-more' data-bs-toggle='dropdown'><i class='fas fa-ellipsis-v'></i></button><ul class='dropdown-menu dropdown-menu-end shadow-sm border-0 small'><li><a class='dropdown-item py-2' href='#' onclick='pinMessage(" + m.id + ")'><i class='fas fa-thumbtack me-2 text-primary'></i> Pin Message</a></li><li><a class='dropdown-item py-2' href='#' onclick='bumpGroup()'><i class='fas fa-arrow-up me-2 text-info'></i> Bump Chat</a></li>" + (isMine ? "<li><a class='dropdown-item py-2' href='#' onclick='editMessage(" + m.id + ", \"" + (m.message || "").replace(/'/g, "\\\\'") + "\")'><i class='fas fa-edit me-2 text-success'></i> Edit Message</a></li>" : "") + (isMine || currentUserRole === "admin" ? "<li><a class='dropdown-item py-2 text-danger' href='#' onclick='deleteMessage(" + m.id + ")'><i class='fas fa-trash me-2'></i> Delete Message</a></li>" : "") + "</ul></div>";
                        
                        if (m.message_type === "image") content = '<img src="../' + m.attachment_path + '" class="message-image shadow-sm" onclick="window.open(this.src)">';
                        else if (m.message_type === "evac") {
                            const evacName = m.ref_data ? m.ref_data.name : "Evacuation Center";
                            const evacAddr = m.ref_data ? m.ref_data.address : "Location details not available";
                            const mapId = "map-" + m.id;
                            
                            // If we have coordinates, render map
                            if (m.ref_data && m.ref_data.latitude && m.ref_data.longitude && userCoords) {
                                content = '<div class="share-card shadow-sm p-2" style="width: 250px;">' +
                                    '<div id="' + mapId + '" style="height: 150px; width: 100%; border-radius: 8px; background: #eee; margin-bottom: 8px;">' +
                                        '<div class="d-flex align-items-center justify-content-center h-100 text-muted small">Loading Map...</div>' +
                                    '</div>' +
                                    '<i class="fas fa-hotel text-success me-2"></i><b>' + evacName + '</b><br>' +
                                    '<small class="text-muted">' + evacAddr + '</small>' +
                                    '<script>initMessageMap("' + mapId + '", ' + userCoords.lat + ', ' + userCoords.lng + ', ' + m.ref_data.latitude + ', ' + m.ref_data.longitude + ');<\/script>' +
                                '</div>';
                            } else {
                                content = '<div class="share-card shadow-sm"><i class="fas fa-hotel text-success me-2"></i><b>' + evacName + '</b><br><small class="text-muted">' + evacAddr + '</small></div>';
                            }
                        } else if (m.message_type === "hotline") {
                            const hotName = m.ref_data ? m.ref_data.name : "Emergency Hotline";
                            const hotNum = m.ref_data ? m.ref_data.number : "Number not available";
                            content = '<div class="share-card shadow-sm"><i class="fas fa-phone text-primary me-2"></i><b>' + hotName + '</b><br><span class="text-primary fw-bold">' + hotNum + '</span></div>';
                        }
                        
                        // Chat head (avatar)
                        let avatarHtml = '<div class="message-avatar">' + name[0].toUpperCase() + '</div>';
                        const normalizedMessagePhoto = m.profile_photo && m.profile_photo.startsWith('/') ? m.profile_photo.slice(1) : m.profile_photo;
                        const normalizedCurrentPhoto = CURRENT_USER_PHOTO && CURRENT_USER_PHOTO.startsWith('/') ? CURRENT_USER_PHOTO.slice(1) : CURRENT_USER_PHOTO;
                        if (normalizedMessagePhoto) {
                            avatarHtml = '<img src="../' + normalizedMessagePhoto + '" class="message-avatar" style="object-fit: cover;">';
                        } else if (isMine && normalizedCurrentPhoto) {
                            avatarHtml = '<img src="../' + normalizedCurrentPhoto + '" class="message-avatar" style="object-fit: cover;">';
                        }

                        return '<div class="message-container ' + (isMine ? "mine" : "others") + ' ' + (isGrouped ? "grouped" : "") + '">' + avatarHtml + '<div class="message-content">' + (!isGrouped ? '<div class="message-info">' + (isMine ? "You" : name) + ' ' + (m.group_role == "admin" ? '<span class="badge bg-danger ms-1" style="font-size:0.5rem">Admin</span>' : "") + ' • ' + time + '</div>' : "") + '<div class="bubble-wrapper">' + content + dropdownHtml + '</div></div></div>';
                    }).join("");
                    if (atBottom) area.scrollTop = area.scrollHeight;
                } else {
                    document.getElementById("message-area").innerHTML = '<div class="text-center p-5 text-danger small">Failed to load messages.</div>';
                }
            })
            .catch(err => {
                console.error("Admin chat loading error:", err);
                const area = document.getElementById("message-area");
                if (area) area.innerHTML = '<div class="text-center p-5 text-danger small">Network error loading messages.</div>';
            });
    }

    window.pinMessage = function(msgId) {
        const fd = new FormData(); fd.append("message_id", msgId); fd.append("group_id", currentGroupId);
        fetch("../api/chat_api.php?action=pin_message", {method: "POST", body: fd}).then(() => loadMessages(currentGroupId));
    }

    window.unpinMessage = function() {
        const fd = new FormData(); fd.append("group_id", currentGroupId);
        fetch("../api/chat_api.php?action=unpin_message", {method: "POST", body: fd}).then(() => loadMessages(currentGroupId));
    }

    window.deleteMessage = function(msgId) {
        if (!confirm("Delete this message?")) return;
        const fd = new FormData(); fd.append("message_id", msgId);
        fetch("../api/chat_api.php?action=delete_message", {method: "POST", body: fd}).then(() => loadMessages(currentGroupId));
    }

    window.editMessage = function(msgId, oldMsg) {
        const newMsg = prompt("Edit message:", oldMsg);
        if (newMsg === null || newMsg.trim() === "") return;
        const fd = new FormData(); fd.append("message_id", msgId); fd.append("message", newMsg);
        fetch("../api/chat_api.php?action=edit_message", {method: "POST", body: fd}).then(() => loadMessages(currentGroupId));
    }

    window.bumpGroup = function() {
        const fd = new FormData(); fd.append("group_id", currentGroupId);
        fetch("../api/chat_api.php?action=bump_group", {method: "POST", body: fd}).then(() => loadMyGroups());
    }

    window.uploadGroupPhoto = function() {
        const input = document.getElementById("group-photo-input");
        if (!input.files[0]) return;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("photo", input.files[0]);
        fetch("../api/chat_api.php?action=update_group_photo", {method: "POST", body: fd})
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById("sidebar-photo-preview").innerHTML = '<img src="../' + data.photo + '" style="width: 100%; height: 100%; object-fit: cover;">';
                    loadMyGroups();
                }
            });
    }

    window.openGroupSettings = function() {
        toggleSettings();
    }
    function loadMembers() {
        fetch("../api/chat_api.php?action=get_members&group_id=" + currentGroupId)
            .then(res => res.json()).then(data => {
            const isSystemAdmin = (CURRENT_USER_ROLE === "admin");
            document.getElementById("member-list").innerHTML = data.members.map(m => '<div class="list-group-item px-0 py-3 border-0 border-bottom d-flex align-items-center justify-content-between"><div class="d-flex align-items-center">' + (m.profile_photo ? '<img src="../' + m.profile_photo + '" class="rounded-circle me-2" style="width: 32px; height: 32px; object-fit: cover;">' : '<div class="avatar bg-light text-primary rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.7rem;">' + m.username[0].toUpperCase() + '</div>') + '<div><div class="fw-bold small">' + (m.full_name || m.username) + ' ' + (m.nickname ? '(' + m.nickname + ')' : "") + '</div><small class="text-muted">' + m.role.toUpperCase() + '</small></div></div><div class="d-flex gap-1"><button class="btn btn-xs btn-light rounded-circle" onclick="setNickname(' + m.id + ', \'' + (m.nickname || "") + '\')"><i class="fas fa-user-tag text-primary"></i></button>' + (m.id != CURRENT_USER_ID ? '<button class="btn btn-xs btn-light rounded-circle" onclick="kickMember(' + m.id + ')" title="Remove"><i class="fas fa-user-minus text-danger"></i></button>' : "") + (m.role === "admin" ? '<button class="btn btn-xs btn-light rounded-circle" onclick="removeAdminRole(' + m.id + ')" title="Demote to Member"><i class="fas fa-user-shield text-warning"></i></button>' : "") + (m.id != CURRENT_USER_ID ? '<button class="btn btn-xs btn-light rounded-circle" onclick="toggleMuteMember(' + m.id + ')" title="' + (m.is_muted ? 'Unmute' : 'Mute') + '"><i class="fas ' + (m.is_muted ? 'fa-volume-mute text-warning' : 'fa-volume-up text-muted') + '"></i></button>' : "") + '</div></div>').join("");
        });

        // Load pending members
        fetch("../api/chat_api.php?action=get_members&group_id=" + currentGroupId + "&fetch_pending=true")
            .then(res => res.json()).then(data => {
            document.getElementById("pending-member-list").innerHTML = data.members.map(m => 
                '<div class="list-group-item px-0 py-3 border-0 border-bottom d-flex align-items-center justify-content-between"><div class="d-flex align-items-center">' + (m.profile_photo ? '<img src="../' + m.profile_photo + '" class="rounded-circle me-2" style="width: 32px; height: 32px; object-fit: cover;">' : '<div class="avatar bg-light text-primary rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.7rem;">' + m.username[0].toUpperCase() + '</div>') + '<div><div class="fw-bold small">' + (m.full_name || m.username) + '</div><small class="text-muted">PENDING</small></div></div><div class="d-flex gap-1"><button class="btn btn-xs btn-success rounded-pill" onclick="approveMember(' + m.id + ')">Approve</button><button class="btn btn-xs btn-danger rounded-pill" onclick="rejectMember(' + m.id + ')">Reject</button></div></div>'
            ).join("");
        });
    }

    window.approveMember = function(uid) {
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid);
        fetch("../api/chat_api.php?action=approve_member", {method: "POST", body: fd}).then(() => loadMembers());
    }

    window.rejectMember = function(uid) {
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid);
        fetch("../api/chat_api.php?action=reject_member", {method: "POST", body: fd}).then(() => loadMembers());
    }

    window.toggleMuteMember = function(uid) {
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid);
        fetch("../api/chat_api.php?action=toggle_mute_member", {method: "POST", body: fd}).then(() => loadMembers());
    }

    window.removeAdminRole = function(uid) {
        if (!confirm("Remove admin privileges from this user?")) return;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid);
        fetch("../api/chat_api.php?action=remove_admin_role", {method: "POST", body: fd}).then(() => loadMembers());
    }

    window.setNickname = function(uid, old) {
        const nick = prompt("Enter nickname:", old); if (nick === null) return;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid); fd.append("nickname", nick);
        fetch("../api/chat_api.php?action=set_nickname", {method: "POST", body: fd}).then(() => loadMembers());
    }

    window.kickMember = function(uid) {
        if (!confirm("Kick?")) return;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid);
        fetch("../api/chat_api.php?action=kick_member", {method: "POST", body: fd}).then(() => loadMembers());
    }

    window.renameGroup = function() {
        const name = document.getElementById("rename-group-input").value;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("name", name);
        fetch("../api/chat_api.php?action=update_group_name", {method: "POST", body: fd}).then(() => { 
            document.getElementById("current-group-name").innerText = name;
            document.getElementById("sidebar-group-name").innerText = name;
            loadMyGroups(); 
        });
    }

    window.openAddMemberModal = function() {
        fetch("../api/chat_api.php?action=get_available_users&group_id=" + currentGroupId).then(res => res.json()).then(data => {
            document.getElementById("available-users-list").innerHTML = data.users.map(u => '<div class="list-group-item p-3 d-flex justify-content-between align-items-center"><small>' + (u.full_name || u.username) + '</small><button class="btn btn-xs btn-primary rounded-pill" onclick="addMember(' + u.id + ')">Add</button></div>').join("");
            addMemberModal.show();
        });
    }

    window.addMember = function(uid) {
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("target_user_id", uid);
        fetch("../api/chat_api.php?action=add_member", {method: "POST", body: fd}).then(() => { addMemberModal.hide(); loadMembers(); });
    }

    window.openShareModal = function() {
        fetch("../api/chat_api.php?action=get_shareables").then(res => res.json()).then(data => {
            document.getElementById("share-evac-list").innerHTML = data.evacs.map(e => '<button class="list-group-item list-group-item-action py-3" onclick="shareItem(\'evac\', ' + e.id + ')">' + e.name + '</button>').join("");
            document.getElementById("share-hotline-list").innerHTML = data.hotlines.map(h => '<button class="list-group-item list-group-item-action py-3" onclick="shareItem(\'hotline\', ' + h.id + ')">' + h.name + '</button>').join("");
            shareModal.show();
        });
    }

    window.shareItem = function(type, id) {
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("message_type", type); fd.append("ref_id", id); fd.append("message", type === 'evac' ? "Shared an evacuation center" : "Shared an emergency hotline");
        fetch("../api/chat_api.php?action=send_message", {method: "POST", body: fd}).then(() => { shareModal.hide(); loadMessages(currentGroupId); });
    }

    loadMyGroups();

    document.getElementById("chat-form").addEventListener("submit", function(e) {
        e.preventDefault(); const input = document.getElementById("chat-input"); const msg = input.value.trim(); if (!msg) return;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("message", msg);
        if (userCoords) {
            fd.append("lat", userCoords.lat);
            fd.append("lng", userCoords.lng);
        }
        fetch("../api/chat_api.php?action=send_message", {method: "POST", body: fd}).then(() => { input.value = ""; loadMessages(currentGroupId); });
    });

    document.getElementById("photo-input").addEventListener("change", function() {
        if (!this.files[0]) return;
        const fd = new FormData(); fd.append("group_id", currentGroupId); fd.append("message_type", "image"); fd.append("photo", this.files[0]);
        fetch("../api/chat_api.php?action=send_message", {method: "POST", body: fd}).then(() => { this.value=""; loadMessages(currentGroupId); });
    });

    // Mention Functionality
    const chatInput = document.getElementById("chat-input");
    const mentionList = document.getElementById("mention-list");
    let mentionSearchActive = false;

    chatInput.addEventListener("input", function(e) {
        const value = this.value;
        const cursorPosition = this.selectionStart;
        const lastChar = value[cursorPosition - 1];
        const textBeforeCursor = value.substring(0, cursorPosition);
        const words = textBeforeCursor.split(/\s/);
        const lastWord = words[words.length - 1];

        if (lastWord.startsWith("@")) {
            mentionSearchActive = true;
            const query = lastWord.substring(1).toLowerCase();
            showMentionDropdown(query);
        } else {
            mentionSearchActive = false;
            mentionList.classList.add("d-none");
        }
    });

    function showMentionDropdown(query) {
        fetch("../api/chat_api.php?action=get_members&group_id=" + currentGroupId)
            .then(res => res.json()).then(data => {
                if (data.success) {
                    let members = data.members;
                    
                    // Add AI Chatbot to the list
                    members.push({
                        id: "bot",
                        username: "chatbot",
                        full_name: "SafePath AI",
                        profile_photo: null,
                        is_bot: true
                    });

                    const filtered = members.filter(m => 
                        (m.username && m.username.toLowerCase().includes(query)) || 
                        (m.full_name && m.full_name.toLowerCase().includes(query)) ||
                        (m.nickname && m.nickname.toLowerCase().includes(query))
                    );

                    if (filtered.length > 0) {
                        let html = "";
                        filtered.forEach(m => {
                            let name = m.username || "chatbot";
                            let fullName = m.full_name || m.username || "SafePath AI";
                            let photo = m.profile_photo;
                            let firstChar = (name[0] || "C").toUpperCase();
                            
                            let avatarHtml = photo ? 
                                "<img src='../" + photo + "' class='rounded-circle me-2' style='width: 24px; height: 24px; object-fit: cover;'>" : 
                                "<div class='avatar bg-light text-primary rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold' style='width: 24px; height: 24px; font-size: 0.6rem;'>" + firstChar + "</div>";
                            
                            let badgeHtml = m.is_bot ? "<span class='badge bg-primary ms-2' style='font-size: 0.5rem;'>AI</span>" : "";
                            
                            html += "<div class='mention-item p-2 border-bottom d-flex align-items-center cursor-pointer' onclick='insertMention(\"" + name + "\")'>" + 
                                   avatarHtml + "<small class='fw-bold'>" + fullName + "</small>" + badgeHtml + "</div>";
                        });
                        mentionList.innerHTML = html;
                        mentionList.classList.remove("d-none");
                    } else {
                        mentionList.classList.add("d-none");
                    }
                }
            });
    }

    window.insertMention = function(username) {
        const value = chatInput.value;
        const cursorPosition = chatInput.selectionStart;
        const textBeforeCursor = value.substring(0, cursorPosition);
        const textAfterCursor = value.substring(cursorPosition);
        
        const words = textBeforeCursor.split(/\s/);
        words[words.length - 1] = "@" + username + " ";
        
        chatInput.value = words.join(" ") + textAfterCursor;
        mentionList.classList.add("d-none");
        mentionSearchActive = false;
        chatInput.focus();
    };

    // Close mention list when clicking outside
    document.addEventListener("click", function(e) {
        if (!mentionList.contains(e.target) && e.target !== chatInput) {
            mentionList.classList.add("d-none");
            mentionSearchActive = false;
        }
    });
});
</script>
EOD;

include '../includes/layouts/footer.php'; 
?>
