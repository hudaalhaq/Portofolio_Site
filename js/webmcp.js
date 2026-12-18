/* Progressive enhancement: never replace or shim the browser WebMCP API. */
(() => {
    const context = navigator.modelContext;
    if (!context || typeof context.registerTool !== 'function') return;
    let portfolio;
    const load = () => portfolio || (portfolio = fetch('/assets/portfolio.json').then(response => {
        if (!response.ok) throw new Error('Portfolio information is unavailable.');
        return response.json();
    }).catch(error => { portfolio = undefined; throw error; }));
    const result = value => ({ content: [{ type: 'text', text: JSON.stringify(value) }] });
    const tools = [
        {
            name: 'get_portfolio_profile',
            description: 'Read the published engineer biography, CV and contact/profile links. Does not send messages.',
            inputSchema: { type: 'object', properties: {}, additionalProperties: false },
            execute: async () => result((await load()).profile)
        },
        {
            name: 'search_portfolio_projects',
            description: 'Find portfolio project summaries and real detail URLs. Coming-soon pages are labeled.',
            inputSchema: { type: 'object', properties: { query: { type: 'string', maxLength: 200, description: 'Optional name or description search.' } }, additionalProperties: false },
            execute: async (args = {}) => {
                if (typeof (args.query ?? '') !== 'string' || (args.query || '').length > 200) throw new Error('Invalid query.');
                const query = (args.query || '').toLowerCase();
                return result((await load()).projects.filter(project => (project.name + ' ' + project.description).toLowerCase().includes(query)));
            }
        }
    ];
    tools.forEach(tool => {
        try {
            Promise.resolve(context.registerTool(tool)).catch(error => console.warn('WebMCP registration unavailable:', error));
        } catch (error) { console.warn('WebMCP registration unavailable:', error); }
    });
})();
