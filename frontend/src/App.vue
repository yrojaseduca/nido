<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useWorkspaceStore } from './stores/workspace';
import { apiRequest } from './services/api';
import { createTask as createTaskRequest, fetchTasks, updateTaskStatus } from './services/tasks';
import { createInvitation, fetchInvitations, revokeInvitation } from './services/invitations';
import { createEvent, fetchEvents } from './services/events';
import { fetchMembers, removeMember, updateMemberRole } from './services/members';
import { decideAssignment, fetchPendingAssignments, proposeAssignment } from './services/assignments';
import { addChecklistItem, addTaskComment, fetchTaskDetail, updateChecklistItem } from './services/task-details';
import { fetchBalance } from './services/balance';

const active = ref('Inicio');
const homeSection = ref('workspaces');
const composerOpen = ref(false);
const workspaceStore = useWorkspaceStore();
const authenticated = ref(Boolean(localStorage.getItem('nido_token')));
const authMode = ref('login');
const authError = ref('');
const authSubmitting = ref(false);
const authForm = ref({ name: '', email: '', password: '' });
const verificationToken = ref('');
const workspaceName = ref('');
const workspaceError = ref('');
const workspaceSubmitting = ref(false);
const invitations = ref([]);
const invitationEmail = ref('');
const invitationRole = ref('member');
const invitationError = ref('');
const invitationSubmitting = ref(false);
const invitationActionBusy = ref(false);
const invitationLoadError = ref('');
const events = ref([]);
const eventTitle = ref('');
const eventStart = ref('');
const eventSubmitting = ref(false);
const eventLoadError = ref('');
const eventCreateError = ref('');
const members = ref([]);
const memberError = ref('');
const checklistError = ref('');
const checklistSubmitting = ref(false);
const checklistBusyId = ref(null);
const commentError = ref('');
const commentSubmitting = ref(false);
const taskStatusError = ref('');
const assignments = ref([]);
const assignmentError = ref('');
const assignmentBusy = ref(false);
const memberBusyId = ref(null);
const detailTask = ref(null);
const detailError = ref('');
const detailLoading = ref(false);
const checklistTitle = ref('');
const commentBody = ref('');
const taskDueAt = ref('');
const taskEstimatedMinutes = ref('');
const taskEffort = ref('');
const taskInstructions = ref('');
const taskError = ref('');
const taskSubmitting = ref(false);
const calendarView = ref('week');
const calendarDate = ref('');
const tasks = ref([]);
const balance = ref(null);
const balanceError = ref('');
const balanceLoading = ref(false);
const membersLoading = ref(false);
const hasSelectedWorkspace = ref(false);
const dataError = ref('');
const tasksLoading = ref(false);
const eventsLoading = ref(false);
const invitationsLoading = ref(false);
const assignmentsLoading = ref(false);
let workspaceLoadSequence = 0;
const tabs = ['Inicio', 'Calendario', 'Tareas', 'Balance', 'Mi hogar'];
calendarDate.value = localDateIso(new Date());
function mapTask(task) {
    const dueAt = task.due_at ? task.due_at.replace('T', ' ') : null;
    return { id: task.id, title: task.title, dueAt, time: dueAt ? dueAt.slice(8, 16) : 'Sin fecha', category: task.visibility === 'private' ? 'Personal' : 'Hogar', color: task.visibility === 'private' ? 'pink' : 'blue', done: task.status === 'completed' };
}
const selectedCalendarDate = computed(() => new Date(`${calendarDate.value}T12:00:00`));
function localDateIso(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}
const calendarDays = computed(() => {
    const date = new Date(selectedCalendarDate.value);
    const offset = (date.getDay() + 6) % 7;
    date.setDate(date.getDate() - offset);
    return Array.from({ length: 7 }, (_, index) => {
        const day = new Date(date);
        day.setDate(date.getDate() + index);
        return { label: day.toLocaleDateString('es-ES', { weekday: 'short' }).slice(0, 2).toUpperCase(), number: day.getDate(), iso: localDateIso(day) };
    });
});
const monthDays = computed(() => {
    const first = new Date(selectedCalendarDate.value.getFullYear(), selectedCalendarDate.value.getMonth(), 1);
    const start = new Date(first);
    start.setDate(1 - ((first.getDay() + 6) % 7));
    return Array.from({ length: 42 }, (_, index) => { const day = new Date(start); day.setDate(start.getDate() + index); return { number: day.getDate(), iso: localDateIso(day), current: day.getMonth() === first.getMonth() }; });
});
const calendarEvents = computed(() => {
    const selected = selectedCalendarDate.value;
    const start = new Date(selected);
    const end = new Date(selected);
    if (calendarView.value === 'week') {
        const offset = (selected.getDay() + 6) % 7;
        start.setDate(selected.getDate() - offset);
        end.setDate(start.getDate() + 6);
    } else if (calendarView.value === 'month') {
        start.setDate(1);
        end.setMonth(selected.getMonth() + 1, 0);
    }
    const startIso = localDateIso(start);
    const endIso = localDateIso(end);
    return events.value.filter((event) => {
        const date = event.starts_at.slice(0, 10);
        return date >= startIso && date <= endIso;
    });
});

function moveCalendar(direction) {
    const date = new Date(selectedCalendarDate.value);
    date.setDate(date.getDate() + (calendarView.value === 'month' ? direction * 30 : direction * (calendarView.value === 'week' ? 7 : 1)));
    calendarDate.value = localDateIso(date);
}

function setCalendarView(view) {
    calendarView.value = view;
}

function formatEventTime(event) {
    const date = event.starts_at.replace('T', ' ');
    const day = `${date.slice(8, 10)}/${date.slice(5, 7)}`;
    const time = date.slice(11, 16);
    return calendarView.value === 'day' ? time : `${day} · ${time}`;
}

onMounted(() => workspaceStore.load());

watch(() => workspaceStore.selectedId, async (workspaceId) => {
    const requestSequence = ++workspaceLoadSequence;
    hasSelectedWorkspace.value = Boolean(workspaceId);
    if (!workspaceId) {
        tasks.value = [];
        events.value = [];
        members.value = [];
        balance.value = null;
        invitations.value = [];
        eventLoadError.value = '';
        dataError.value = '';
        memberError.value = '';
        balanceError.value = '';
        balanceLoading.value = false;
        membersLoading.value = false;
        invitationLoadError.value = '';
        tasksLoading.value = false;
        eventsLoading.value = false;
        invitationsLoading.value = false;
        return;
    }
    if (!workspaceId || !authenticated.value) return;
    dataError.value = '';
    tasks.value = [];
    events.value = [];
    eventLoadError.value = '';
    members.value = [];
    memberError.value = '';
    balance.value = null;
    balanceError.value = '';
    membersLoading.value = true;
    balanceLoading.value = true;
    tasksLoading.value = true;
    eventsLoading.value = true;
    try {
        const response = await fetchTasks(workspaceId);
        if (requestSequence !== workspaceLoadSequence) return;
        tasks.value = (response.data || []).map(mapTask);
    } catch {
        if (requestSequence !== workspaceLoadSequence) return;
        tasks.value = [];
        dataError.value = 'No se pudieron cargar las tareas del hogar.';
    } finally {
        if (requestSequence === workspaceLoadSequence) tasksLoading.value = false;
    }
    if (workspaceStore.selectedWorkspace?.role === 'admin') {
        invitationLoadError.value = '';
        invitationsLoading.value = true;
        try {
            const response = await fetchInvitations(workspaceId);
            if (requestSequence !== workspaceLoadSequence) return;
            invitations.value = response.data || [];
        } catch {
            if (requestSequence !== workspaceLoadSequence) return;
            invitations.value = [];
            invitationLoadError.value = 'No se pudieron cargar las invitaciones.';
        } finally {
            if (requestSequence === workspaceLoadSequence) invitationsLoading.value = false;
        }
    } else {
        invitations.value = [];
        invitationLoadError.value = '';
    }
    try { const response = await fetchEvents(workspaceId); if (requestSequence !== workspaceLoadSequence) return; events.value = response.data || []; } catch { if (requestSequence !== workspaceLoadSequence) return; events.value = []; eventLoadError.value = 'No se pudieron cargar los eventos del hogar.'; }
    finally { if (requestSequence === workspaceLoadSequence) eventsLoading.value = false; }
    try { const response = await fetchMembers(workspaceId); if (requestSequence !== workspaceLoadSequence) return; members.value = response.data || []; } catch { if (requestSequence !== workspaceLoadSequence) return; members.value = []; memberError.value = 'No se pudieron cargar los miembros del hogar.'; }
    finally { if (requestSequence === workspaceLoadSequence) membersLoading.value = false; }
    try { const response = await fetchBalance(workspaceId); if (requestSequence !== workspaceLoadSequence) return; balance.value = response.data; } catch {
        if (requestSequence !== workspaceLoadSequence) return;
        balance.value = null;
        balanceError.value = 'No se pudo cargar el balance del hogar.';
    } finally { if (requestSequence === workspaceLoadSequence) balanceLoading.value = false; }
}, { immediate: true });

onMounted(async () => {
    if (authenticated.value) {
        assignmentError.value = '';
        assignmentsLoading.value = true;
        try { assignments.value = (await fetchPendingAssignments()).data || []; } catch {
            assignments.value = [];
            assignmentError.value = 'No se pudieron cargar tus solicitudes de asignación.';
        } finally { assignmentsLoading.value = false; }
    }
});

async function submitAuth() {
    authError.value = '';
    authSubmitting.value = true;
    if (authMode.value === 'verify') {
        try {
            await apiRequest('/auth/verify-email', { method: 'POST', body: JSON.stringify({ token: verificationToken.value }) });
            authMode.value = 'login';
            authError.value = 'Email verificado. Ya puedes iniciar sesión.';
        } catch (error) { authError.value = error.message; } finally { authSubmitting.value = false; }
        return;
    }
    try {
        const endpoint = authMode.value === 'login' ? '/auth/login' : '/auth/register';
        const response = await apiRequest(endpoint, { method: 'POST', body: JSON.stringify(authForm.value) });
        if (authMode.value === 'register') {
            authError.value = 'Cuenta creada. Verifica tu email antes de iniciar sesión.';
            authMode.value = 'login';
            return;
        }
        localStorage.setItem('nido_token', response.data.token);
        authenticated.value = true;
        await workspaceStore.load();
    } catch (error) {
        authError.value = error.message;
    } finally {
        authSubmitting.value = false;
    }
}

function logout() {
    localStorage.removeItem('nido_token');
    localStorage.removeItem('nido_workspace_id');
    authenticated.value = false;
    workspaceStore.workspaces = [];
}

async function createWorkspace() {
    if (workspaceSubmitting.value) return;
    workspaceError.value = '';
    if (!workspaceName.value.trim()) return;
    workspaceSubmitting.value = true;
    try {
        const response = await apiRequest('/workspaces', { method: 'POST', body: JSON.stringify({ name: workspaceName.value }) });
        await workspaceStore.load();
        workspaceStore.select(response.data.id);
        workspaceName.value = '';
    } catch (error) {
        workspaceError.value = error.message;
    } finally {
        workspaceSubmitting.value = false;
    }
}

async function createTask(title) {
    if (!title.trim() || taskSubmitting.value) return;
    taskError.value = '';
    taskSubmitting.value = true;
    if (!workspaceStore.selectedId) {
        taskError.value = 'Crea o selecciona un hogar antes de añadir tareas.';
        taskSubmitting.value = false;
        return;
    }
    try {
        await createTaskRequest(workspaceStore.selectedId, title.trim(), 'shared', taskDueAt.value, { estimated_minutes: taskEstimatedMinutes.value ? Number(taskEstimatedMinutes.value) : null, effort: taskEffort.value ? Number(taskEffort.value) : null, instructions: taskInstructions.value });
        const response = await fetchTasks(workspaceStore.selectedId);
        tasks.value = (response.data || []).map(mapTask);
        composerOpen.value = false;
        taskDueAt.value = '';
        taskEstimatedMinutes.value = '';
        taskEffort.value = '';
        taskInstructions.value = '';
    } catch (error) {
        taskError.value = error.message || 'No se pudo guardar la tarea.';
    } finally {
        taskSubmitting.value = false;
    }
}

async function sendInvitation() {
    if (invitationSubmitting.value) return;
    invitationError.value = '';
    if (!invitationEmail.value.trim() || !workspaceStore.selectedId) return;
    invitationSubmitting.value = true;
    try {
        const response = await createInvitation(workspaceStore.selectedId, invitationEmail.value, invitationRole.value);
        invitations.value.unshift(response.data);
        invitationEmail.value = '';
    } catch (error) {
        invitationError.value = error.message;
    } finally {
        invitationSubmitting.value = false;
    }
}

async function cancelInvitation(invitation) {
    if (invitationActionBusy.value) return;
    invitationError.value = '';
    invitationActionBusy.value = true;
    try {
        await revokeInvitation(workspaceStore.selectedId, invitation.id);
        invitation.status = 'revoked';
    } catch (error) {
        invitationError.value = error.message;
    } finally {
        invitationActionBusy.value = false;
    }
}

async function addEvent() {
    if (eventSubmitting.value) return;
    eventError.value = '';
    eventCreateError.value = '';
    if (!eventTitle.value.trim() || !eventStart.value || !workspaceStore.selectedId) return;
    eventSubmitting.value = true;
    try {
        const response = await createEvent(workspaceStore.selectedId, { title: eventTitle.value.trim(), starts_at: eventStart.value.replace('T', ' '), visibility: 'shared' });
        events.value.push(response.data);
        eventTitle.value = '';
        eventStart.value = '';
    } catch (error) { eventCreateError.value = error.message; } finally { eventSubmitting.value = false; }
}

async function changeMemberRole(member, role) {
    memberError.value = '';
    memberBusyId.value = member.id;
    try {
        await updateMemberRole(workspaceStore.selectedId, member.id, role);
        member.role = role;
    } catch (error) {
        memberError.value = error.message;
    } finally {
        memberBusyId.value = null;
    }
}

async function kickMember(member) {
    memberError.value = '';
    memberBusyId.value = member.id;
    try {
        await removeMember(workspaceStore.selectedId, member.id);
        member.active = 0;
    } catch (error) {
        memberError.value = error.message;
    } finally {
        memberBusyId.value = null;
    }
}

async function decideAssignmentRequest(assignment, decision) {
    if (assignmentBusy.value) return;
    assignmentError.value = '';
    assignmentBusy.value = true;
    try {
        await decideAssignment(assignment.id, decision);
        assignments.value = assignments.value.filter((item) => item.id !== assignment.id);
    } catch (error) {
        assignmentError.value = error.message;
    } finally {
        assignmentBusy.value = false;
    }
}

async function assignTask(task, event) {
    if (!workspaceStore.selectedId || !task.id || !event.target.value) return;
    memberError.value = '';
    const select = event.target;
    assignmentActionError.value = '';
    try {
        await proposeAssignment(workspaceStore.selectedId, task.id, Number(select.value));
        select.value = '';
    } catch (error) {
        assignmentActionError.value = error.message;
    }
}

async function openTask(task) {
    if (!workspaceStore.selectedId || !task.id) return;
    detailError.value = '';
    detailLoading.value = true;
    detailTask.value = null;
    try { detailTask.value = (await fetchTaskDetail(workspaceStore.selectedId, task.id)).data; } catch (error) { detailError.value = error.message; } finally { detailLoading.value = false; }
}

async function addChecklist() {
    if (!checklistTitle.value.trim() || checklistSubmitting.value) return;
    checklistError.value = '';
    if (!detailTask.value) return;
    checklistSubmitting.value = true;
    try {
        const item = (await addChecklistItem(workspaceStore.selectedId, detailTask.value.id, checklistTitle.value.trim())).data;
        detailTask.value.checklist.push(item);
        checklistTitle.value = '';
    } catch (error) {
        checklistError.value = error.message;
    } finally {
        checklistSubmitting.value = false;
    }
}

async function toggleChecklist(item) {
    checklistError.value = '';
    const previous = item.completed;
    checklistBusyId.value = item.id;
    try {
        await updateChecklistItem(workspaceStore.selectedId, detailTask.value.id, item.id, !previous);
        item.completed = previous ? 0 : 1;
    } catch (error) {
        checklistError.value = error.message;
    } finally {
        checklistBusyId.value = null;
    }
}

async function addComment() {
    if (!commentBody.value.trim() || commentSubmitting.value) return;
    commentError.value = '';
    if (!detailTask.value) return;
    commentSubmitting.value = true;
    try {
        const comment = (await addTaskComment(workspaceStore.selectedId, detailTask.value.id, commentBody.value.trim())).data;
        detailTask.value.comments.push(comment);
        commentBody.value = '';
    } catch (error) {
        commentError.value = error.message;
    } finally {
        commentSubmitting.value = false;
    }
}

async function toggleTask(task) {
    const nextStatus = task.done ? 'pending' : 'completed';
    taskStatusError.value = '';
    if (!workspaceStore.selectedId || !task.id) {
        taskStatusError.value = 'No se puede actualizar una tarea sin hogar seleccionado.';
        return;
    }
    try {
        await updateTaskStatus(workspaceStore.selectedId, task.id, nextStatus);
        task.done = !task.done;
    } catch (error) {
        taskStatusError.value = error.message;
    }
}

</script>

<template>
    <div v-if="!authenticated" class="auth-background">
        <main class="auth-card">
            <div class="auth-logo">⌂</div><p class="eyebrow">Nuestro hogar</p>
            <h1>{{ authMode === 'login' ? 'Bienvenido de nuevo' : authMode === 'register' ? 'Crea tu cuenta' : 'Verifica tu email' }}</h1>
            <p class="auth-description">Organiza, comparte y equilibra tu hogar.</p>
            <form class="auth-form" @submit.prevent="submitAuth">
                <label v-if="authMode === 'verify'">Token de verificación<input v-model="verificationToken" required placeholder="Pega aquí tu token"></label>
                <label v-if="authMode === 'register'">Nombre<input v-model="authForm.name" required autocomplete="name" placeholder="Tu nombre"></label>
                <label v-if="authMode !== 'verify'">Email<input v-model="authForm.email" required type="email" autocomplete="email" placeholder="tu@email.com"></label>
                <label v-if="authMode !== 'verify'">Contraseña<input v-model="authForm.password" required minlength="8" type="password" autocomplete="current-password" placeholder="Mínimo 8 caracteres"></label>
                <p v-if="authError" class="auth-error">{{ authError }}</p><button class="primary-button" type="submit" :disabled="authSubmitting">{{ authSubmitting ? 'Enviando…' : authMode === 'login' ? 'Entrar' : authMode === 'verify' ? 'Verificar email' : 'Crear cuenta' }}</button>
            </form>
            <button class="auth-switch" @click="authMode = authMode === 'login' ? 'register' : 'login'">{{ authMode === 'login' ? '¿Aún no tienes cuenta? Regístrate' : 'Volver al login' }}</button><button v-if="authMode === 'login'" class="auth-switch" @click="authMode = 'verify'">Tengo un token de verificación</button>
        </main>
    </div>
    <div v-else class="app-background">
        <main class="app-shell">
            <header class="topbar">
                <div><select v-if="workspaceStore.workspaces.length" v-model="workspaceStore.selectedId" class="workspace-select" @change="workspaceStore.select(workspaceStore.selectedId)"><option v-for="workspace in workspaceStore.workspaces" :key="workspace.id" :value="workspace.id">{{ workspace.name }}</option></select><p v-else class="eyebrow">Nuestro hogar</p><h1>Organiza tu hogar</h1><p class="date-label">{{ new Date().toLocaleDateString('es-ES', { weekday: 'long', day: 'numeric', month: 'long' }) }}</p></div>
                <div class="header-actions"><button class="icon-button">♧<span>2</span></button><button class="avatar avatar-blue" aria-label="Cerrar sesión" @click="logout">A</button></div>
            </header>
            <section v-if="active === 'Inicio'" class="summary-grid">
                <article class="summary-card summary-blue"><strong>{{ tasksLoading ? '…' : tasks.length }}</strong><span>Tareas</span></article>
                <article class="summary-card summary-green"><strong>{{ tasksLoading ? '…' : tasks.filter((task) => task.done).length }}</strong><span>Hechas</span></article>
                <article class="summary-card summary-pink"><strong>{{ assignmentsLoading ? '…' : assignments.length }}</strong><span>Solicitudes</span></article>
            </section>
            <section v-if="active === 'Inicio'" class="section-block"><div class="section-heading"><h2>Tareas del hogar</h2><button class="text-button" @click="active = 'Tareas'">Ver todas ›</button></div><p v-if="tasksLoading" class="calendar-empty">Cargando tareas…</p><p v-else-if="dataError" class="auth-error">{{ dataError }}</p><p v-else-if="!tasks.length" class="calendar-empty">No hay tareas para mostrar.</p>
                <p v-if="taskStatusError" class="auth-error">{{ taskStatusError }}</p><div class="task-list"><article v-for="task in tasks" :key="task.id" class="task-card" :class="{ 'task-done': task.done }">
                    <button class="check-button" :class="{ checked: task.done }" @click="toggleTask(task)">{{ task.done ? '✓' : '' }}</button>
                    <div class="task-icon" :class="`task-${task.color}`">▣</div><div class="task-content"><strong>{{ task.title }}</strong><span>{{ task.time }} · {{ task.category }}</span></div><div class="avatar avatar-pink">M</div>
                </article></div>
            </section>
            <section v-if="active === 'Inicio' && assignmentsLoading" class="request-card"><p class="calendar-empty">Cargando solicitudes…</p></section><section v-else-if="active === 'Inicio' && assignmentError" class="request-card"><p class="auth-error">{{ assignmentError }}</p></section><section v-else-if="active === 'Inicio' && assignments.length" class="request-card"><div class="request-icon">✉</div><div><strong>Tienes {{ assignments.length }} solicitud{{ assignments.length === 1 ? '' : 'es' }}</strong><p>{{ assignments[0].proposed_by }} quiere asignarte<br>“{{ assignments[0].title }}”.</p><p v-if="assignmentError" class="auth-error">{{ assignmentError }}</p><div class="assignment-actions"><button :disabled="assignmentBusy" @click="decideAssignmentRequest(assignments[0], 'accepted')">Aceptar</button><button :disabled="assignmentBusy" @click="decideAssignmentRequest(assignments[0], 'rejected')">Rechazar</button></div></div></section>
            <section v-if="active === 'Inicio'" class="activity-card"><div class="section-heading"><h2>Actividad del hogar</h2></div><p class="calendar-empty">La actividad reciente aún no está disponible.</p></section>
            <section v-if="active === 'Calendario'" class="content-view"><div class="section-heading"><h2>{{ selectedCalendarDate.toLocaleDateString('es-ES', { month: 'long', year: 'numeric' }) }}</h2><div class="calendar-controls"><button @click="moveCalendar(-1)">‹</button><button @click="moveCalendar(1)">›</button></div></div><div class="calendar-views"><button :class="{ selected: calendarView === 'day' }" @click="calendarView = 'day'">Día</button><button :class="{ selected: calendarView === 'week' }" @click="calendarView = 'week'">Semana</button><button :class="{ selected: calendarView === 'month' }" @click="calendarView = 'month'">Mes</button></div><div v-if="calendarView !== 'month'" class="calendar-strip"><span v-for="day in calendarDays" :key="day.iso">{{ day.label }}</span><strong v-for="day in calendarDays" :key="`number-${day.iso}`" :class="{ today: day.iso === calendarDate }" @click="calendarDate = day.iso">{{ day.number }}</strong></div><div v-else class="month-grid"><button v-for="day in monthDays" :key="day.iso" :class="{ muted: !day.current, today: day.iso === calendarDate }" @click="calendarDate = day.iso">{{ day.number }}</button></div><h3>{{ selectedCalendarDate.toLocaleDateString('es-ES', { weekday: 'long', day: 'numeric', month: 'long' }) }}</h3><p v-if="eventsLoading" class="calendar-empty">Cargando eventos…</p><p v-else-if="eventLoadError" class="auth-error">{{ eventLoadError }}</p><template v-else><article v-for="event in calendarEvents" :key="`event-${event.id}`" class="calendar-task event-task"><time>{{ formatEventTime(event) }}</time><div><strong>{{ event.title }}</strong><span>Cita compartida</span></div></article><p v-if="!calendarEvents.length" class="calendar-empty">No hay citas para este día.</p></template><form class="event-create" @submit.prevent="addEvent"><input v-model="eventTitle" required placeholder="Nueva cita"><input v-model="eventStart" required type="datetime-local"><button class="primary-button" :disabled="eventSubmitting">{{ eventSubmitting ? 'Guardando…' : 'Añadir al calendario' }}</button><p v-if="eventCreateError" class="auth-error">{{ eventCreateError }}</p></form></section>
            <section v-if="active === 'Tareas'" class="content-view"><div class="section-heading"><h2>Tareas</h2></div><p v-if="tasksLoading" class="calendar-empty">Cargando tareas…</p><p v-else-if="dataError" class="auth-error">{{ dataError }}</p><p v-if="taskStatusError || memberError" class="auth-error">{{ taskStatusError || memberError }}</p><p v-else-if="!tasksLoading && !dataError && !tasks.length" class="calendar-empty">No hay tareas para mostrar.</p><div class="task-list"><article v-for="task in tasks" :key="`all-${task.id}`" class="task-card" @click="openTask(task)"><button class="check-button" :class="{ checked: task.done }" @click.stop="toggleTask(task)">{{ task.done ? '✓' : '' }}</button><div class="task-icon" :class="`task-${task.color}`">▣</div><div class="task-content"><strong>{{ task.title }}</strong><span>{{ task.time }} · {{ task.category }}</span></div><select v-if="task.id && members.length" class="task-assign-select" @click.stop @change="assignTask(task, $event)"><option value="">Asignar</option><option v-for="member in members" :key="member.id" :value="member.id">{{ member.name }}</option></select></article></div></section>
            <section v-if="active === 'Balance'" class="content-view"><div class="section-heading"><h2>Balance</h2></div><p v-if="balanceLoading" class="calendar-empty">Cargando balance…</p><p v-else-if="balanceError" class="auth-error">{{ balanceError }}</p><div v-else-if="balance" class="balance-card"><h3>Tiempo estimado</h3><p>{{ Math.round(Number(balance.time.estimated_minutes || 0) / 60 * 10) / 10 }} h · {{ Math.round(Number(balance.time.actual_minutes || 0) / 60 * 10) / 10 }} h registradas</p><h3>Esfuerzo medio</h3><p>{{ Number(balance.effort.average_effort || 0).toFixed(1) }} / 5 en {{ balance.effort.rated_tasks }} tareas valoradas</p><h3>Por miembro</h3><p v-for="person in balance.people" :key="person.id">{{ person.name }} · {{ Math.round(Number(person.estimated_minutes || 0) / 60 * 10) / 10 }} h estimadas</p></div><p v-else-if="!hasSelectedWorkspace" class="calendar-empty">Selecciona un hogar para consultar su balance.</p><p v-else class="calendar-empty">No hay datos de balance disponibles.</p></section>
            <section v-if="active === 'Mi hogar'" class="empty-view"><div class="empty-icon">♧</div><h2>Mi hogar</h2><div class="home-tabs"><button :class="{ selected: homeSection === 'workspaces' }" @click="homeSection = 'workspaces'">Hogares</button><button :class="{ selected: homeSection === 'invitations' }" @click="homeSection = 'invitations'">Invitaciones</button><button :class="{ selected: homeSection === 'members' }" @click="homeSection = 'members'">Miembros</button></div><template v-if="homeSection === 'workspaces'"><p v-if="workspaceStore.loading" class="calendar-empty">Cargando hogares…</p><p v-else-if="workspaceStore.error" class="auth-error">{{ workspaceStore.error }}</p><p v-else-if="!workspaceStore.workspaces.length">Crea tu primer hogar para empezar a organizarte.</p><button v-for="workspace in workspaceStore.workspaces" :key="workspace.id" class="workspace-row" @click="workspaceStore.select(workspace.id)">{{ workspace.name }} <span>{{ workspace.role }}</span></button><form class="workspace-create" @submit.prevent="createWorkspace"><input v-model="workspaceName" placeholder="Nombre del nuevo hogar"><button class="primary-button" :disabled="workspaceSubmitting">{{ workspaceSubmitting ? 'Creando…' : 'Crear hogar' }}</button><p v-if="workspaceError" class="auth-error">{{ workspaceError }}</p></form></template><div v-if="homeSection === 'members'" class="members-panel"><h3>Miembros del hogar</h3><p v-if="!workspaceStore.selectedId" class="calendar-empty">Selecciona un hogar para consultar sus miembros.</p><p v-else-if="membersLoading" class="calendar-empty">Cargando miembros…</p><p v-else-if="memberError" class="auth-error">{{ memberError }}</p><template v-else><p v-if="!members.filter((item) => item.active).length" class="calendar-empty">No hay miembros disponibles.</p><div v-for="member in members.filter((item) => item.active)" :key="member.id" class="member-row"><span><strong>{{ member.name }}</strong><small>{{ member.email }}</small></span><select :value="member.role" :disabled="memberBusyId === member.id || workspaceStore.selectedWorkspace?.role !== 'admin'" @change="changeMemberRole(member, $event.target.value)"><option value="admin">Admin</option><option value="member">Miembro</option><option value="guest">Invitado</option></select><button v-if="workspaceStore.selectedWorkspace?.role === 'admin'" :disabled="memberBusyId === member.id" @click="kickMember(member)">{{ memberBusyId === member.id ? 'Guardando…' : 'Expulsar' }}</button></div></template></div><div v-if="homeSection === 'invitations' && workspaceStore.selectedWorkspace?.role === 'admin'" class="invitation-panel"><h3>Invitar a tu hogar</h3><p v-if="invitationsLoading" class="calendar-empty">Cargando invitaciones…</p><p v-else-if="invitationLoadError" class="auth-error">{{ invitationLoadError }}</p><template v-else><p v-if="!invitations.length" class="calendar-empty">No hay invitaciones para este hogar.</p><form @submit.prevent="sendInvitation"><input v-model="invitationEmail" type="email" required placeholder="email@ejemplo.com"><select v-model="invitationRole"><option value="member">Miembro</option><option value="guest">Invitado</option><option value="admin">Administrador</option></select><button class="primary-button" :disabled="invitationSubmitting">{{ invitationSubmitting ? 'Enviando…' : 'Enviar invitación' }}</button><p v-if="invitationError" class="auth-error">{{ invitationError }}</p></form><div v-for="invitation in invitations" :key="invitation.id || invitation.token" class="invitation-row"><span>{{ invitation.email }} · {{ invitation.role }}</span><button v-if="invitation.status === 'pending'" :disabled="invitationActionBusy" @click="cancelInvitation(invitation)">{{ invitationActionBusy ? 'Guardando…' : 'Revocar' }}</button><small>{{ invitation.status }}</small></div></template></div><p v-if="homeSection === 'invitations' && workspaceStore.selectedWorkspace?.role !== 'admin'" class="calendar-empty">Solo los administradores pueden gestionar invitaciones.</p></section>
        </main>
        <div v-if="detailLoading || detailError || detailTask" class="modal-backdrop" @click.self="detailTask = null"><article class="task-detail"><button class="modal-close" @click="detailTask = null; detailError = ''; detailLoading = false">×</button><template v-if="detailTask"><h2>{{ detailTask.title }}</h2><p v-if="detailTask.instructions">{{ detailTask.instructions }}</p><h3>Checklist</h3><label v-for="item in detailTask.checklist" :key="item.id" class="checklist-item"><input type="checkbox" :checked="Boolean(item.completed)" :disabled="checklistBusyId === item.id" @change="toggleChecklist(item)">{{ item.title }}</label><p v-if="checklistError" class="auth-error">{{ checklistError }}</p><form @submit.prevent="addChecklist"><input v-model="checklistTitle" placeholder="Añadir elemento"><button class="primary-button" :disabled="checklistSubmitting">{{ checklistSubmitting ? 'Guardando…' : 'Añadir' }}</button></form><h3>Comentarios</h3><p v-for="comment in detailTask.comments" :key="comment.id" class="task-comment"><strong>{{ comment.author }}</strong> {{ comment.body }}</p><p v-if="commentError" class="auth-error">{{ commentError }}</p><form @submit.prevent="addComment"><input v-model="commentBody" placeholder="Escribe un comentario"><button class="primary-button" :disabled="commentSubmitting">{{ commentSubmitting ? 'Enviando…' : 'Comentar' }}</button></form></template><p v-if="detailLoading" class="calendar-empty">Cargando tarea…</p><p v-if="detailError" class="auth-error">{{ detailError }}</p></article></div>
        <button class="floating-action" aria-label="Crear tarea" @click="composerOpen = true">+</button>
        <nav class="bottom-nav"><button v-for="tab in tabs" :key="tab" class="nav-item" :class="{ active: active === tab }" @click="active = tab"><span class="nav-icon">{{ tab === 'Inicio' ? '⌂' : tab === 'Tareas' ? '✓' : tab === 'Balance' ? '◔' : tab === 'Calendario' ? '▣' : '♧' }}</span>{{ tab }}</button></nav>
        <div v-if="composerOpen" class="modal-backdrop" @click.self="composerOpen = false"><form class="task-composer" @submit.prevent="createTask($event.target.title.value)"><button type="button" class="modal-close" @click="composerOpen = false">×</button><h2>Nueva tarea</h2><p>Añade algo para {{ workspaceStore.selectedWorkspace?.name || 'Nuestro hogar' }}</p><input name="title" autofocus placeholder="¿Qué hay que hacer?"><label class="task-date-field">Fecha y hora<input v-model="taskDueAt" type="datetime-local"></label><label class="task-date-field">Minutos estimados<input v-model="taskEstimatedMinutes" type="number" min="1" placeholder="Ej. 30"></label><label class="task-date-field">Esfuerzo<select v-model="taskEffort"><option value="">Sin valorar</option><option value="1">1 · Muy bajo</option><option value="2">2 · Bajo</option><option value="3">3 · Medio</option><option value="4">4 · Alto</option><option value="5">5 · Muy alto</option></select></label><label class="task-date-field">Instrucciones<textarea v-model="taskInstructions" rows="2" placeholder="Detalles opcionales"></textarea></label><div class="composer-options"><span>Compartida</span></div><p v-if="taskError" class="auth-error">{{ taskError }}</p><button class="primary-button" :disabled="taskSubmitting">{{ taskSubmitting ? 'Guardando…' : 'Crear tarea' }}</button></form></div>
    </div>
</template>
