// Javascript functions for WeLearn course format.

M.course = M.course || {};
M.course.format = M.course.format || {};

/**
 * Get sections config for this format.
 *
 * @return {object} section list configuration
 */
M.course.format.get_config = function() {
    return {
        container_node: 'div',
        container_class: 'welearn-modules-list',
        section_node: 'div',
        section_class: 'welearn-section'
    };
};
