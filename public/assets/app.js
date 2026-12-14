'use strict';

const STATUS_LABELS = {
    pending: 'Pendente',
    in_progress: 'Em andamento',
    done: 'Concluída',
};

const PRIORITY_LABELS = {
    low: 'Baixa',
    medium: 'Média',
    high: 'Alta',
};

const form = document.querySelector('#task-form');
const titleInput = document.querySelector('#title');
const priorityInput = document.querySelector('#priority');
const descriptionInput = document.querySelector('#description');
const dueDateInput = document.querySelector('#due_date');
const submitButton = document.querySelector('#submit-button');
const formFeedback = document.querySelector('#form-feedback');

const taskList = document.querySelector('#task-list');
const taskTemplate = document.querySelector('#task-template');
const taskCount = document.querySelector('#task-count');
const emptyState = document.querySelector('#empty-state');
const listFeedback = document.querySelector('#list-feedback');
const refreshButton = document.querySelector('#refresh-button');
const filterStatus = document.querySelector('#filter-status');
const filterPriority = document.querySelector('#filter-priority');
const clearFilters = document.querySelector('#clear-filters');

const dateFormatter = new Intl.DateTimeFormat('pt-BR');
let loadSequence = 0;

function hideFeedback(element) {
    element.hidden = true;
    element.replaceChildren();
    element.className = 'feedback';
}

function showFeedback(element, message, details = [], type = 'error') {
    element.replaceChildren();
    element.className = `feedback feedback--${type}`;
    element.hidden = false;

    const paragraph = document.createElement('p');
    paragraph.textContent = message;
    element.append(paragraph);

    if (Array.isArray(details) && details.length > 0) {
        const list = document.createElement('ul');
        for (const detail of details) {
            if (!detail || !detail.message) {
                continue;
            }
            const item = document.createElement('li');
            item.textContent = detail.field
                ? `${detail.field}: ${detail.message}`
                : detail.message;
            list.append(item);
        }
        if (list.childElementCount > 0) {
            element.append(list);
        }
    }
}

async function apiRequest(path, options = {}) {
    const headers = { Accept: 'application/json' };
    if (options.body) {
        headers['Content-Type'] = 'application/json';
    }

    let response;
    try {
        response = await fetch(path, {
            ...options,
            headers: { ...headers, ...(options.headers || {}) },
        });
    } catch (error) {
        throw new Error('Não foi possível conectar à API. Verifique se o servidor está rodando.');
    }

    const text = await response.text();
    let data = null;
    if (text) {
        try {
            data = JSON.parse(text);
        } catch (error) {
            data = null;
        }
    }

    if (!response.ok) {
        const apiError = data && data.error ? data.error : {};
        const requestError = new Error(apiError.message || `Erro HTTP ${response.status}`);
        requestError.details = apiError.details || [];
        throw requestError;
    }

    return data;
}

function formatDate(value) {
    if (!value) {
        return '';
    }
    const parts = value.split('-').map(Number);
    if (parts.length !== 3 || parts.some((part) => !Number.isFinite(part))) {
        return value;
    }
    return dateFormatter.format(new Date(parts[0], parts[1] - 1, parts[2]));
}

function isOverdue(value, status) {
    if (!value || status === 'done') {
        return false;
    }
    const parts = value.split('-').map(Number);
    if (parts.length !== 3 || parts.some((part) => !Number.isFinite(part))) {
        return false;
    }
    const due = new Date(parts[0], parts[1] - 1, parts[2]);
    due.setHours(23, 59, 59, 999);
    return due < new Date();
}

function buildTaskCard(task) {
    const fragment = taskTemplate.content.cloneNode(true);
    const article = fragment.querySelector('.task');
    if (Object.prototype.hasOwnProperty.call(STATUS_LABELS, task.status)) {
        article.classList.add(`task--${task.status}`);
    }

    fragment.querySelector('.task__title').textContent = task.title;

    const priorityBadge = fragment.querySelector('.badge--priority');
    priorityBadge.textContent = PRIORITY_LABELS[task.priority] || task.priority;
    priorityBadge.classList.add(`badge--${task.priority}`);

    const description = fragment.querySelector('.task__description');
    if (task.description) {
        description.textContent = task.description;
    } else {
        description.remove();
    }

    const statusSelect = fragment.querySelector('.task__status');
    statusSelect.value = task.status;
    statusSelect.setAttribute('aria-label', `Status de ${task.title}`);
    statusSelect.addEventListener('change', () => updateTaskStatus(task, statusSelect));

    const due = fragment.querySelector('.task__due');
    if (task.due_date) {
        due.textContent = `Prazo: ${formatDate(task.due_date)}`;
        if (isOverdue(task.due_date, task.status)) {
            due.classList.add('task__due--overdue');
        }
    } else {
        due.textContent = 'Sem prazo';
        due.classList.add('muted');
    }

    const deleteButton = fragment.querySelector('.task__delete');
    deleteButton.addEventListener('click', () => deleteTask(task, deleteButton));

    return fragment;
}

function renderTasks(tasks) {
    taskList.replaceChildren();
    taskCount.textContent = tasks.length === 1 ? '1 tarefa' : `${tasks.length} tarefas`;
    emptyState.hidden = tasks.length > 0;

    for (const task of tasks) {
        taskList.append(buildTaskCard(task));
    }
}

async function loadTasks() {
    const sequence = ++loadSequence;
    const params = new URLSearchParams({ limit: '100' });
    if (filterStatus.value) {
        params.set('status', filterStatus.value);
    }
    if (filterPriority.value) {
        params.set('priority', filterPriority.value);
    }

    try {
        const tasks = await apiRequest(`/tasks?${params.toString()}`);
        if (sequence !== loadSequence) {
            return;
        }
        renderTasks(Array.isArray(tasks) ? tasks : []);
        hideFeedback(listFeedback);
    } catch (error) {
        if (sequence !== loadSequence) {
            return;
        }
        taskCount.textContent = 'Erro ao carregar';
        showFeedback(listFeedback, error.message, error.details || []);
    }
}

async function updateTaskStatus(task, select) {
    const previousStatus = task.status;
    select.disabled = true;

    try {
        const updated = await apiRequest(`/tasks/${task.id}`, {
            method: 'PATCH',
            body: JSON.stringify({ status: select.value }),
        });
        task.status = updated.status;
        await loadTasks();
    } catch (error) {
        select.value = previousStatus;
        select.disabled = false;
        showFeedback(listFeedback, error.message, error.details || []);
    }
}

async function deleteTask(task, button) {
    if (!window.confirm(`Remover a tarefa "${task.title}"?`)) {
        return;
    }

    button.disabled = true;
    try {
        await apiRequest(`/tasks/${task.id}`, { method: 'DELETE' });
        await loadTasks();
        showFeedback(listFeedback, 'Tarefa removida com sucesso.', [], 'success');
    } catch (error) {
        button.disabled = false;
        showFeedback(listFeedback, error.message, error.details || []);
    }
}

function setSubmitting(isSubmitting) {
    submitButton.disabled = isSubmitting;
    submitButton.textContent = isSubmitting ? 'Salvando...' : 'Adicionar tarefa';
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    hideFeedback(formFeedback);

    const title = titleInput.value.trim();
    if (!title) {
        showFeedback(formFeedback, 'Informe um título para a tarefa.');
        titleInput.focus();
        return;
    }

    const payload = {
        title,
        priority: priorityInput.value,
    };

    const description = descriptionInput.value.trim();
    if (description) {
        payload.description = description;
    }

    if (dueDateInput.value) {
        payload.due_date = dueDateInput.value;
    }

    setSubmitting(true);
    try {
        const created = await apiRequest('/tasks', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        form.reset();
        showFeedback(formFeedback, `Tarefa "${created.title}" criada com sucesso.`, [], 'success');
        await loadTasks();
        titleInput.focus();
    } catch (error) {
        showFeedback(formFeedback, error.message, error.details || []);
    } finally {
        setSubmitting(false);
    }
});

filterStatus.addEventListener('change', loadTasks);
filterPriority.addEventListener('change', loadTasks);
refreshButton.addEventListener('click', loadTasks);
clearFilters.addEventListener('click', () => {
    filterStatus.value = '';
    filterPriority.value = '';
    loadTasks();
});

loadTasks();
