<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Developer extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
            exit;
        }

        $role = $this->session->userdata('role');

        if ($role !== 'developer' && $role !== 'admin') {
            show_error('Forbidden: Developer access only.', 403);
            exit;
        }

        $this->load->model('Api_model');
        $this->load->library('form_validation');
        $this->load->helper(['url', 'form', 'security']);

        $this->output->set_header('X-Content-Type-Options: nosniff');
        $this->output->set_header('X-Frame-Options: SAMEORIGIN');
        $this->output->set_header('X-XSS-Protection: 1; mode=block');
    }

    public function index()
    {
        $user_id = (int) $this->session->userdata('user_id');

        $data['title'] = 'Developer API Dashboard';
        $data['api_keys'] = $this->Api_model->get_user_keys($user_id);
        $data['usage_logs'] = $this->Api_model->get_usage_logs($user_id);

        /*
         * Raw API key is shown once only after generation.
         * It is not stored in the database.
         */
        $data['new_api_key'] = $this->session->flashdata('new_api_key');
        $data['new_api_key_meta'] = $this->session->flashdata('new_api_key_meta');

        $this->load->view('developer/index', $data);
    }

    public function generate()
    {
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Method Not Allowed', 405);
            return;
        }

        $this->form_validation->set_rules(
            'client_type',
            'Client Type',
            'required|trim|in_list[ar_app,analytics_dashboard,general]'
        );

        $this->form_validation->set_rules(
            'client_name',
            'Client Name',
            'trim|xss_clean|max_length[100]'
        );

        if ($this->form_validation->run() !== TRUE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('developer');
            return;
        }

        $user_id = (int) $this->session->userdata('user_id');
        $client_type = $this->input->post('client_type', TRUE);
        $client_name = $this->input->post('client_name', TRUE);

        /*
         * VERY IMPORTANT:
         * Do not manually insert into api_keys in this controller.
         * Api_model::generate_key() stores only:
         * key_hash, key_prefix, client_name, client_type, permissions.
         */
        $result = $this->Api_model->generate_key(
            $user_id,
            $client_type,
            $client_name
        );

        if (!$result) {
            $this->session->set_flashdata(
                'error',
                'Failed to generate API key. Please try again.'
            );

            redirect('developer');
            return;
        }

        /*
         * The raw key is shown once only.
         * It is not saved in the database.
         */
        $this->session->set_flashdata('new_api_key', $result['api_key']);

        $this->session->set_flashdata('new_api_key_meta', [
            'id'          => $result['id'],
            'key_prefix'  => $result['key_prefix'],
            'client_name' => $result['client_name'],
            'client_type' => $result['client_type'],
            'permissions' => $result['permissions']
        ]);

        $this->session->set_flashdata(
            'success',
            'API key generated successfully. Copy it now because it will only be shown once.'
        );

        redirect('developer');
    }

    public function revoke($id)
    {
        $id = (int) $id;
        $user_id = (int) $this->session->userdata('user_id');

        if ($id <= 0) {
            show_error('Invalid API key ID.', 400);
            return;
        }

        $revoked = $this->Api_model->revoke_key($id, $user_id);

        if ($revoked) {
            $this->session->set_flashdata('success', 'API key revoked successfully.');
        } else {
            $this->session->set_flashdata('error', 'Unable to revoke API key.');
        }

        redirect('developer');
    }
}