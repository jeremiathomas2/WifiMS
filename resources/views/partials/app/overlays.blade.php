<div class="notif-panel" id="notifPanel"
     data-endpoint="{{ route('notifications.index') }}"
     data-read-all="{{ route('notifications.read-all') }}"
     data-read-template="{{ route('notifications.read', ['notification' => '__ID__']) }}"
     data-destroy-template="{{ route('notifications.destroy', ['notification' => '__ID__']) }}"
     aria-label="Notifications">
    <div class="notif-header">
        <div>
            <h3>Notifications</h3>
            <span class="notif-unread-label" id="notifUnreadLabel">Loading…</span>
        </div>
        <div class="notif-header-actions">
            <button type="button" class="btn btn-secondary btn-sm" id="notifMarkAll">Mark all read</button>
            <button type="button" class="modal-close" id="notifClose" aria-label="Close notifications"><i class="fas fa-times"></i></button>
        </div>
    </div>
    <div class="notif-list" id="notifList" aria-live="polite">
        <div class="notif-loading"><span class="spinner"></span> Loading notifications…</div>
    </div>
    <div class="notif-footer">
        <a href="{{ route('settings.notifications') }}">Notification preferences</a>
        <span>Latest 30</span>
    </div>
</div>
<div class="settings-panel" id="settingsPanel"><div class="settings-panel-header"><h3>UI Customization</h3><button type="button" class="modal-close" onclick="closeSettings()"><i class="fas fa-times"></i></button></div><div class="settings-section"><div class="settings-row"><label>Dark / Light Mode</label><button type="button" class="toggle-switch" id="themeTogglePanel" onclick="toggleTheme()"></button></div></div><div class="settings-section"><div class="color-swatches"><button type="button" class="swatch active" style="background:#0f172a;" data-var="--sidebar-bg" data-val="#0f172a" onclick="setColor(this)"></button><button type="button" class="swatch" style="background:#1e3a5f;" data-var="--sidebar-bg" data-val="#1e3a5f" onclick="setColor(this)"></button><button type="button" class="swatch" style="background:#06b6d4;" data-val="#06b6d4" onclick="setAccent(this)"></button></div></div><div class="settings-section"><div class="settings-row"><label>Compact Sidebar</label><button type="button" class="toggle-switch" id="compactToggle" onclick="toggleCompactSidebar()"></button></div><div class="settings-row"><label>Transitions</label><button type="button" class="toggle-switch on" id="animToggle" onclick="toggleAnimations()"></button></div><div class="settings-row"><label>Hover Effects</label><button type="button" class="toggle-switch on" id="hoverToggle" onclick="toggleHover()"></button></div></div><div class="settings-section"><button type="button" class="btn btn-secondary w-full" onclick="resetSettings()">Reset to Defaults</button></div></div>

<div class="modal-overlay" id="addUserModal">
    <div class="modal">
        <form method="POST" action="{{ route('subscribers.store') }}">
            @csrf
            <div class="modal-header"><div class="modal-title">Add New Subscriber</div><button type="button" class="modal-close" onclick="closeModal('addUserModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="mb-12"><label class="form-label">Full Name</label><input class="form-control" type="text" name="name" placeholder="e.g. John Mwenda" required></div>
                <div class="mb-12"><label class="form-label">Phone Number</label><input class="form-control" type="text" name="phone" placeholder="+255 7XX XXX XXX" required></div>
                <div class="mb-12"><label class="form-label">Email</label><input class="form-control" type="email" name="email" placeholder="optional"></div>
                <div class="mb-12"><label class="form-label">Branch</label>
                    <select class="form-control" name="branch_id">
                        <option value="">No branch</option>
                        @foreach (\App\Models\Branch::orderBy('name')->get() as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-12"><label class="form-label">Device Limit</label><input class="form-control" type="number" name="device_limit" value="1" min="1" max="20"></div>
                <input type="hidden" name="status" value="active">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">Cancel</button><button type="submit" class="btn btn-primary">Create User</button></div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="addPlanModal">
    <div class="modal">
        <form method="POST" action="{{ route('subscriptions.packages.store') }}">
            @csrf
            <div class="modal-header"><div class="modal-title">Create Subscription Package</div><button type="button" class="modal-close" onclick="closeModal('addPlanModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="mb-12"><label class="form-label">Package Name</label><input class="form-control" type="text" name="name" placeholder="Daily Plan" required></div>
                <div class="mb-12"><label class="form-label">Price (TZS)</label><input class="form-control" type="number" name="price" step="0.01" placeholder="2000" required></div>
                <div class="mb-12"><label class="form-label">Duration</label>
                    <div class="flex gap-8">
                        <input class="form-control" type="number" name="duration_value" value="1" min="1" style="max-width:120px;">
                        <select class="form-control" name="duration_unit">
                            <option value="hour">Hours</option>
                            <option value="day" selected>Days</option>
                            <option value="week">Weeks</option>
                            <option value="month">Months</option>
                        </select>
                    </div>
                </div>
                <div class="mb-12"><label class="form-label">Speed Limit (Mbps)</label><input class="form-control" type="number" step="0.01" name="speed_limit_mbps" placeholder="5"></div>
                <div class="mb-12"><label class="form-label">Device Limit</label><input class="form-control" type="number" name="device_limit" value="1" min="1" max="20"></div>
                <div class="mb-12"><label class="form-label">Hotspot Profile</label><input class="form-control" type="text" name="hotspot_profile" placeholder="daily"></div>
                <div class="mb-12"><label class="auth-checkbox"><input type="checkbox" name="is_active" value="1" checked><span>Visible on customer portal</span></label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('addPlanModal')">Cancel</button><button type="submit" class="btn btn-primary">Create Package</button></div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editPlanModal">
    <div class="modal">
        <form method="POST" id="editPlanForm" action="#">
            @csrf
            @method('PUT')
            <input type="hidden" name="package_id" value="">
            <div class="modal-header"><div class="modal-title">Edit Subscription Package</div><button type="button" class="modal-close" onclick="closeModal('editPlanModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="mb-12"><label class="form-label">Package Name</label><input class="form-control" type="text" name="name" required></div>
                <div class="mb-12"><label class="form-label">Price (TZS)</label><input class="form-control" type="number" name="price" step="0.01" required></div>
                <div class="mb-12"><label class="form-label">Duration</label>
                    <div class="flex gap-8">
                        <input class="form-control" type="number" name="duration_value" min="1" style="max-width:120px;">
                        <select class="form-control" name="duration_unit">
                            <option value="hour">Hours</option>
                            <option value="day">Days</option>
                            <option value="week">Weeks</option>
                            <option value="month">Months</option>
                        </select>
                    </div>
                </div>
                <div class="mb-12"><label class="form-label">Speed Limit (Mbps)</label><input class="form-control" type="number" step="0.01" name="speed_limit_mbps"></div>
                <div class="mb-12"><label class="form-label">Device Limit</label><input class="form-control" type="number" name="device_limit" min="1" max="20"></div>
                <div class="mb-12"><label class="form-label">Hotspot Profile</label><input class="form-control" type="text" name="hotspot_profile"></div>
                <div class="mb-12"><label class="form-label">Description</label><input class="form-control" type="text" name="description" maxlength="255"></div>
                <div class="mb-12">
                    <label class="auth-checkbox"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" id="edit_is_active" value="1"><span>Visible on customer portal</span></label>
                </div>
                <div class="mb-12">
                    <label class="auth-checkbox"><input type="hidden" name="is_featured" value="0"><input type="checkbox" name="is_featured" id="edit_is_featured" value="1"><span>Featured (Popular badge)</span></label>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" onclick="closeModal('editPlanModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button></div>
        </form>
    </div>
</div>
